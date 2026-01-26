<?php
/**
 * Public Data Feed Export - No Authentication Required
 *
 * This file provides public access to data feeds using security tokens.
 * It bypasses Matomo's authentication system.
 *
 * Usage: /plugins/DataFeedExport/public.php?token=YOUR_TOKEN&period=day&date=today
 */

// Prevent direct access check that some setups might have
define('PIWIK_ENABLE_DISPATCH', false);
define('PIWIK_ENABLE_ERROR_HANDLER', false);
define('PIWIK_ENABLE_SESSION_START', false);

// Find and load Matomo
$matomoRoot = realpath(dirname(__FILE__) . '/../../..');
if (!file_exists($matomoRoot . '/index.php')) {
    http_response_code(500);
    die('Error: Could not find Matomo installation.');
}

// Load Matomo environment
require_once $matomoRoot . '/core/bootstrap.php';

use Piwik\Common;
use Piwik\Db;
use Piwik\API\Request;
use Piwik\FrontController;

// Disable error display
@ini_set('display_errors', '0');
error_reporting(0);

// Start output buffering
ob_start();

try {
    // Initialize Matomo environment without authentication
    $environment = new \Piwik\Application\Environment(null);
    $environment->init();

    // Get parameters
    $token = Common::getRequestVar('token', '', 'string');
    $period = Common::getRequestVar('period', 'day', 'string');
    $date = Common::getRequestVar('date', 'today', 'string');
    $filterLimit = Common::getRequestVar('filter_limit', 1000, 'int');

    if (empty($token)) {
        throw new \Exception('Security token is required');
    }

    // Validate period
    if (!in_array($period, ['day', 'week', 'month', 'year', 'range'])) {
        $period = 'day';
    }

    // Get feed by token directly from database
    $table = Common::prefixTable('datafeed');
    $feed = Db::fetchRow("SELECT * FROM " . $table . " WHERE token = ? AND deleted = 0", [$token]);

    if (empty($feed)) {
        throw new \Exception('Invalid token or feed not found');
    }

    $idSite = $feed['idsite'];
    $dimensions = json_decode($feed['dimensions'], true);
    $filters = !empty($feed['filters']) ? json_decode($feed['filters'], true) : [];

    // Get available dimensions
    $availableDimensions = \Piwik\Plugins\DataFeedExport\API::getAvailableDimensions();
    $actionDimensions = \Piwik\Plugins\DataFeedExport\API::getActionDimensions();

    // Fetch visit data using Matomo API (with superuser access for this request)
    \Piwik\Access::getInstance()->setSuperUserAccess(true);

    $visits = Request::processRequest('Live.getLastVisitsDetails', [
        'idSite' => $idSite,
        'period' => $period,
        'date' => $date,
        'segment' => false,
        'filter_limit' => $filterLimit,
        'doNotFetchActions' => false,
    ]);

    $rows = $visits->getRows();

    // Build CSV
    $csv = [];

    // Header row
    $headers = [];
    foreach ($dimensions as $dimension) {
        $headers[] = $availableDimensions[$dimension] ?? $dimension;
    }
    $csv[] = csvEscapeRow($headers);

    // Check if any action-level dimensions are selected
    $hasActionDimensions = !empty(array_intersect($dimensions, $actionDimensions));

    // Data rows
    foreach ($rows as $row) {
        $actionDetails = $row->getColumn('actionDetails');
        if (!is_array($actionDetails)) {
            $actionDetails = [];
        }

        // Get entry/exit pages
        $entryPage = null;
        $exitPage = null;
        $pageviews = array_filter($actionDetails, function($action) {
            return isset($action['type']) && $action['type'] === 'action';
        });
        $pageviews = array_values($pageviews);
        if (!empty($pageviews)) {
            $entryPage = $pageviews[0];
            $exitPage = $pageviews[count($pageviews) - 1];
        }

        // Build visit values
        $visitValues = buildVisitValues($row, $entryPage, $exitPage, $availableDimensions, $actionDimensions);

        if ($hasActionDimensions) {
            if (empty($actionDetails)) {
                $rowValues = array_merge($visitValues, buildActionValues(null, 0));
                if (rowMatchesFilters($rowValues, $filters)) {
                    $rowData = [];
                    foreach ($dimensions as $dim) {
                        $rowData[] = $rowValues[$dim] ?? '';
                    }
                    $csv[] = csvEscapeRow($rowData);
                }
            } else {
                foreach ($actionDetails as $actionIndex => $action) {
                    $actionValues = buildActionValues($action, $actionIndex + 1);
                    $rowValues = array_merge($visitValues, $actionValues);
                    if (rowMatchesFilters($rowValues, $filters)) {
                        $rowData = [];
                        foreach ($dimensions as $dim) {
                            $rowData[] = $rowValues[$dim] ?? '';
                        }
                        $csv[] = csvEscapeRow($rowData);
                    }
                }
            }
        } else {
            if (rowMatchesFilters($visitValues, $filters)) {
                $rowData = [];
                foreach ($dimensions as $dim) {
                    $rowData[] = $visitValues[$dim] ?? '';
                }
                $csv[] = csvEscapeRow($rowData);
            }
        }
    }

    $csvContent = implode("\n", $csv);

    // Build filename
    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $feed['name']);
    $filename .= '_' . $date . '.csv';

    // Add UTF-8 BOM
    $csvContent = "\xEF\xBB\xBF" . $csvContent;

    // Clear output buffers
    while (@ob_get_level()) {
        @ob_end_clean();
    }

    // Send headers
    http_response_code(200);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($csvContent));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $csvContent;
    exit(0);

} catch (\Exception $e) {
    while (@ob_get_level()) {
        @ob_end_clean();
    }

    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error: ' . $e->getMessage();
    exit(1);
}

// Helper functions
function csvEscapeRow($row) {
    $escaped = [];
    foreach ($row as $value) {
        if ($value === null) $value = '';
        $value = str_replace('"', '""', (string)$value);
        if (strpos($value, ',') !== false || strpos($value, '"') !== false || strpos($value, "\n") !== false) {
            $value = '"' . $value . '"';
        }
        $escaped[] = $value;
    }
    return implode(',', $escaped);
}

function buildVisitValues($row, $entryPage, $exitPage, $availableDimensions, $actionDimensions) {
    $values = [];
    foreach ($availableDimensions as $dimKey => $dimLabel) {
        if (in_array($dimKey, $actionDimensions)) continue;

        if ($dimKey === 'entryPageUrl') {
            $values[$dimKey] = $entryPage['url'] ?? '';
        } elseif ($dimKey === 'entryPageTitle') {
            $values[$dimKey] = $entryPage['pageTitle'] ?? '';
        } elseif ($dimKey === 'exitPageUrl') {
            $values[$dimKey] = $exitPage['url'] ?? '';
        } elseif ($dimKey === 'exitPageTitle') {
            $values[$dimKey] = $exitPage['pageTitle'] ?? '';
        } else {
            $value = $row->getColumn($dimKey);
            if (is_array($value)) $value = json_encode($value);
            $values[$dimKey] = $value !== false ? $value : '';
        }
    }
    return $values;
}

function buildActionValues($action, $position) {
    if (empty($action)) {
        return [
            'actionType' => '', 'actionUrl' => '', 'actionTitle' => '', 'actionTimestamp' => '',
            'actionTimeSpent' => '', 'actionTimeSpentPretty' => '', 'actionGenerationTime' => '', 'actionPosition' => '',
            'eventCategory' => '', 'eventAction' => '', 'eventName' => '', 'eventValue' => '',
            'searchKeyword' => '', 'searchCategory' => '', 'searchCount' => '',
            'downloadUrl' => '', 'outlinkUrl' => '',
            'contentName' => '', 'contentPiece' => '', 'contentTarget' => '', 'contentInteraction' => '',
        ];
    }

    $type = $action['type'] ?? '';
    return [
        'actionType' => $type,
        'actionUrl' => $action['url'] ?? '',
        'actionTitle' => $action['pageTitle'] ?? '',
        'actionTimestamp' => $action['timestamp'] ?? '',
        'actionTimeSpent' => $action['timeSpent'] ?? '',
        'actionTimeSpentPretty' => $action['timeSpentPretty'] ?? '',
        'actionGenerationTime' => $action['generationTimeMilliseconds'] ?? '',
        'actionPosition' => $position,
        'eventCategory' => ($type === 'event') ? ($action['eventCategory'] ?? '') : '',
        'eventAction' => ($type === 'event') ? ($action['eventAction'] ?? '') : '',
        'eventName' => ($type === 'event') ? ($action['eventName'] ?? '') : '',
        'eventValue' => ($type === 'event') ? ($action['eventValue'] ?? '') : '',
        'searchKeyword' => ($type === 'search') ? ($action['siteSearchKeyword'] ?? '') : '',
        'searchCategory' => ($type === 'search') ? ($action['siteSearchCategory'] ?? '') : '',
        'searchCount' => ($type === 'search') ? ($action['siteSearchCount'] ?? '') : '',
        'downloadUrl' => ($type === 'download') ? ($action['url'] ?? '') : '',
        'outlinkUrl' => ($type === 'outlink') ? ($action['url'] ?? '') : '',
        'contentName' => $action['contentName'] ?? '',
        'contentPiece' => $action['contentPiece'] ?? '',
        'contentTarget' => $action['contentTarget'] ?? '',
        'contentInteraction' => $action['contentInteraction'] ?? '',
    ];
}

function rowMatchesFilters($rowValues, $filters) {
    if (empty($filters)) return true;

    foreach ($filters as $filter) {
        $dimension = $filter['dimension'] ?? '';
        $operator = $filter['operator'] ?? 'equals';
        $value = $filter['value'] ?? '';

        if (empty($dimension)) continue;

        $rowValue = (string)($rowValues[$dimension] ?? '');
        $filterValue = (string)$value;

        $matches = false;
        switch ($operator) {
            case 'equals': $matches = ($rowValue === $filterValue); break;
            case 'not_equals': $matches = ($rowValue !== $filterValue); break;
            case 'contains': $matches = (stripos($rowValue, $filterValue) !== false); break;
            case 'not_contains': $matches = (stripos($rowValue, $filterValue) === false); break;
            case 'starts_with': $matches = (stripos($rowValue, $filterValue) === 0); break;
            case 'ends_with': $matches = (substr(strtolower($rowValue), -strlen($filterValue)) === strtolower($filterValue)); break;
            case 'regex': $matches = (@preg_match('/' . $filterValue . '/i', $rowValue) === 1); break;
            case 'not_regex': $matches = (@preg_match('/' . $filterValue . '/i', $rowValue) !== 1); break;
            case 'is_empty': $matches = ($rowValue === '' || $rowValue === null); break;
            case 'is_not_empty': $matches = ($rowValue !== '' && $rowValue !== null); break;
            default: $matches = true;
        }

        if (!$matches) return false;
    }
    return true;
}
