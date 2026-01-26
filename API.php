<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\DataFeedExport;

use Piwik\API\Request;
use Piwik\Common;
use Piwik\Piwik;
use Piwik\Site;

/**
 * API for DataFeedExport plugin
 *
 * Allows creating data feed configurations and exporting visit log data as CSV
 *
 * @method static API getInstance()
 */
class API extends \Piwik\Plugin\API
{
    /**
     * Available dimensions for data feeds
     */
    public static function getAvailableDimensions()
    {
        return [
            'idVisit' => 'Visit ID',
            'visitorId' => 'Visitor ID',
            'visitIp' => 'IP Address',
            'fingerprint' => 'Fingerprint',
            'userId' => 'User ID',
            'serverDate' => 'Server Date',
            'serverTimePretty' => 'Server Time',
            'serverDatePretty' => 'Server Date (Pretty)',
            'visitDuration' => 'Visit Duration (seconds)',
            'visitDurationPretty' => 'Visit Duration',
            'actions' => 'Number of Actions',
            'interactions' => 'Number of Interactions',
            'referrerType' => 'Referrer Type',
            'referrerTypeName' => 'Referrer Type Name',
            'referrerName' => 'Referrer Name',
            'referrerKeyword' => 'Referrer Keyword',
            'referrerKeywordPosition' => 'Keyword Position',
            'referrerUrl' => 'Referrer URL',
            'referrerSearchEngineUrl' => 'Search Engine URL',
            'referrerSearchEngineIcon' => 'Search Engine Icon',
            'referrerSocialNetworkUrl' => 'Social Network URL',
            'referrerSocialNetworkIcon' => 'Social Network Icon',
            'language' => 'Language',
            'languageCode' => 'Language Code',
            'deviceType' => 'Device Type',
            'deviceTypeIcon' => 'Device Type Icon',
            'deviceBrand' => 'Device Brand',
            'deviceModel' => 'Device Model',
            'operatingSystem' => 'Operating System',
            'operatingSystemName' => 'OS Name',
            'operatingSystemIcon' => 'OS Icon',
            'operatingSystemCode' => 'OS Code',
            'operatingSystemVersion' => 'OS Version',
            'browserFamily' => 'Browser Family',
            'browserFamilyDescription' => 'Browser Family Description',
            'browser' => 'Browser',
            'browserName' => 'Browser Name',
            'browserIcon' => 'Browser Icon',
            'browserCode' => 'Browser Code',
            'browserVersion' => 'Browser Version',
            'screenType' => 'Screen Type',
            'resolution' => 'Resolution',
            'plugins' => 'Plugins',
            'pluginsIcons' => 'Plugin Icons',
            'continent' => 'Continent',
            'continentCode' => 'Continent Code',
            'country' => 'Country',
            'countryCode' => 'Country Code',
            'countryFlag' => 'Country Flag',
            'region' => 'Region',
            'regionCode' => 'Region Code',
            'city' => 'City',
            'location' => 'Location',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'visitLocalTime' => 'Local Time',
            'visitLocalHour' => 'Local Hour',
            'daysSinceFirstVisit' => 'Days Since First Visit',
            'daysSinceLastVisit' => 'Days Since Last Visit',
            'visitCount' => 'Visit Count',
            'goalConversions' => 'Goal Conversions',
            'siteName' => 'Site Name',
            'siteCurrency' => 'Site Currency',
            'totalEcommerceRevenue' => 'Ecommerce Revenue',
            'totalEcommerceConversions' => 'Ecommerce Conversions',
            'totalEcommerceItems' => 'Ecommerce Items',
            'totalAbandonedCartsRevenue' => 'Abandoned Carts Revenue',
            'totalAbandonedCarts' => 'Abandoned Carts',
            'totalAbandonedCartsItems' => 'Abandoned Carts Items',
            'events' => 'Events',
            'searches' => 'Site Searches',
            'entryPageTitle' => 'Entry Page Title',
            'entryPageUrl' => 'Entry Page URL',
            'exitPageTitle' => 'Exit Page Title',
            'exitPageUrl' => 'Exit Page URL',
        ];
    }

    /**
     * Get all available dimensions that can be used in feeds
     *
     * @return array
     */
    public function getAvailableDimensionsList()
    {
        Piwik::checkUserHasSomeViewAccess();

        $dimensions = self::getAvailableDimensions();
        $result = [];
        foreach ($dimensions as $key => $label) {
            $result[] = ['key' => $key, 'label' => $label];
        }
        return $result;
    }

    /**
     * Get all feeds for a site
     *
     * @param int $idSite
     * @return array
     */
    public function getFeeds($idSite)
    {
        Piwik::checkUserHasViewAccess($idSite);

        $model = new Model();
        $feeds = $model->getAllFeeds($idSite);

        foreach ($feeds as &$feed) {
            $feed['dimensions'] = json_decode($feed['dimensions'], true);
            $feed['filters'] = !empty($feed['filters']) ? json_decode($feed['filters'], true) : [];
        }

        return $feeds;
    }

    /**
     * Get a specific feed
     *
     * @param int $idFeed
     * @return array
     * @throws \Exception
     */
    public function getFeed($idFeed)
    {
        $model = new Model();
        $feed = $model->getFeed($idFeed);

        if (empty($feed)) {
            throw new \Exception('Feed not found');
        }

        Piwik::checkUserHasViewAccess($feed['idsite']);

        $feed['dimensions'] = json_decode($feed['dimensions'], true);
        $feed['filters'] = !empty($feed['filters']) ? json_decode($feed['filters'], true) : [];

        return $feed;
    }

    /**
     * Create a new feed
     *
     * @param int $idSite
     * @param string $name
     * @param array|string $dimensions Array or JSON string of dimensions
     * @param string $description
     * @param array|string $filters Array or JSON string of filters
     * @return int Feed ID
     */
    public function createFeed($idSite, $name, $dimensions = null, $description = '', $filters = null)
    {
        Piwik::checkUserHasViewAccess($idSite);

        $name = trim($name);
        if (empty($name)) {
            throw new \Exception('Feed name cannot be empty');
        }

        // Handle various input formats for dimensions
        if (is_string($dimensions) && !empty($dimensions)) {
            // Decode HTML entities (quotes come as &quot;)
            $dimensions = html_entity_decode($dimensions, ENT_QUOTES, 'UTF-8');

            // URL decode
            $dimensions = urldecode($dimensions);

            // Remove any backslash escaping
            $dimensions = stripslashes($dimensions);

            // Try to decode JSON
            $dimensions = json_decode($dimensions, true);
        }

        if (empty($dimensions) || !is_array($dimensions)) {
            throw new \Exception('At least one dimension is required');
        }

        // Validate dimensions
        $availableDimensions = array_keys(self::getAvailableDimensions());
        foreach ($dimensions as $dimension) {
            if (!in_array($dimension, $availableDimensions)) {
                throw new \Exception('Invalid dimension: ' . $dimension);
            }
        }

        // Handle filters
        $filtersJson = null;
        if (!empty($filters)) {
            if (is_string($filters)) {
                $filters = html_entity_decode($filters, ENT_QUOTES, 'UTF-8');
                $filters = urldecode($filters);
                $filters = stripslashes($filters);
                $filters = json_decode($filters, true);
            }
            if (is_array($filters)) {
                $filtersJson = json_encode($filters);
            }
        }

        $model = new Model();
        Model::addFiltersColumnIfMissing();

        $feedData = [
            'idsite' => $idSite,
            'login' => Piwik::getCurrentUserLogin(),
            'name' => $name,
            'description' => $description,
            'dimensions' => json_encode($dimensions),
            'filters' => $filtersJson,
        ];

        $idFeed = $model->createFeed($feedData);

        return $idFeed;
    }

    /**
     * Update an existing feed
     *
     * @param int $idFeed
     * @param string $name
     * @param array|string $dimensions Array or JSON string of dimensions
     * @param string $description
     * @param array|string $filters Array or JSON string of filters
     * @return bool
     */
    public function updateFeed($idFeed, $name, $dimensions, $description = '', $filters = null)
    {
        $model = new Model();
        $feed = $model->getFeed($idFeed);

        if (empty($feed)) {
            throw new \Exception('Feed not found');
        }

        Piwik::checkUserHasViewAccess($feed['idsite']);

        $name = trim($name);
        if (empty($name)) {
            throw new \Exception('Feed name cannot be empty');
        }

        // Handle various input formats for dimensions
        if (is_string($dimensions) && !empty($dimensions)) {
            // Decode HTML entities (quotes come as &quot;)
            $dimensions = html_entity_decode($dimensions, ENT_QUOTES, 'UTF-8');

            // URL decode
            $dimensions = urldecode($dimensions);

            // Remove any backslash escaping
            $dimensions = stripslashes($dimensions);

            // Try to decode JSON
            $dimensions = json_decode($dimensions, true);
        }

        if (empty($dimensions) || !is_array($dimensions)) {
            throw new \Exception('At least one dimension is required');
        }

        // Validate dimensions
        $availableDimensions = array_keys(self::getAvailableDimensions());
        foreach ($dimensions as $dimension) {
            if (!in_array($dimension, $availableDimensions)) {
                throw new \Exception('Invalid dimension: ' . $dimension);
            }
        }

        // Handle filters
        $filtersJson = null;
        if (!empty($filters)) {
            if (is_string($filters)) {
                $filters = html_entity_decode($filters, ENT_QUOTES, 'UTF-8');
                $filters = urldecode($filters);
                $filters = stripslashes($filters);
                $filters = json_decode($filters, true);
            }
            if (is_array($filters)) {
                $filtersJson = json_encode($filters);
            }
        }

        Model::addFiltersColumnIfMissing();

        $model->updateFeed($idFeed, [
            'name' => $name,
            'description' => $description,
            'dimensions' => json_encode($dimensions),
            'filters' => $filtersJson,
        ]);

        return true;
    }

    /**
     * Delete a feed
     *
     * @param int $idFeed
     * @return bool
     */
    public function deleteFeed($idFeed)
    {
        $model = new Model();
        $feed = $model->getFeed($idFeed);

        if (empty($feed)) {
            throw new \Exception('Feed not found');
        }

        Piwik::checkUserHasViewAccess($feed['idsite']);

        $model->deleteFeed($idFeed);

        return true;
    }

    /**
     * Delete all feeds for a site
     *
     * @param int $idSite
     * @return bool
     */
    public function deleteAllFeeds($idSite)
    {
        Piwik::checkUserHasViewAccess($idSite);

        $model = new Model();
        $feeds = $model->getAllFeeds($idSite);

        foreach ($feeds as $feed) {
            $model->deleteFeed($feed['idfeed']);
        }

        return true;
    }

    /**
     * Export feed data as CSV
     *
     * @param int $idFeed
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @param int $filterLimit
     * @return string CSV content
     */
    public function exportFeed($idFeed, $period = 'day', $date = 'today', $segment = false, $filterLimit = 1000)
    {
        $model = new Model();
        $feed = $model->getFeed($idFeed);

        if (empty($feed)) {
            throw new \Exception('Feed not found');
        }

        Piwik::checkUserHasViewAccess($feed['idsite']);

        $dimensions = json_decode($feed['dimensions'], true);
        $filters = !empty($feed['filters']) ? json_decode($feed['filters'], true) : [];

        // Get visit log data
        $visits = Request::processRequest('Live.getLastVisitsDetails', [
            'idSite' => $feed['idsite'],
            'period' => $period,
            'date' => $date,
            'segment' => $segment,
            'filter_limit' => $filterLimit,
            'doNotFetchActions' => false,
        ]);

        $rows = $visits->getRows();

        // Build CSV
        $csv = [];

        // Header row with dimension labels
        $availableDimensions = self::getAvailableDimensions();
        $headers = [];
        foreach ($dimensions as $dimension) {
            $headers[] = $availableDimensions[$dimension] ?? $dimension;
        }
        $csv[] = $this->csvEscapeRow($headers);

        // Data rows
        foreach ($rows as $row) {
            $actionDetails = $row->getColumn('actionDetails');

            // Get entry page (first action) and exit page (last action)
            $entryPage = null;
            $exitPage = null;
            if (!empty($actionDetails) && is_array($actionDetails)) {
                // Filter to only pageview actions for entry/exit
                $pageviews = array_filter($actionDetails, function($action) {
                    return isset($action['type']) && $action['type'] === 'action';
                });
                $pageviews = array_values($pageviews);

                if (!empty($pageviews)) {
                    $entryPage = $pageviews[0];
                    $exitPage = $pageviews[count($pageviews) - 1];
                }
            }

            // Build row values map for filtering
            $rowValues = [];
            foreach ($availableDimensions as $dimKey => $dimLabel) {
                if ($dimKey === 'entryPageUrl') {
                    $rowValues[$dimKey] = $entryPage['url'] ?? '';
                } elseif ($dimKey === 'entryPageTitle') {
                    $rowValues[$dimKey] = $entryPage['pageTitle'] ?? '';
                } elseif ($dimKey === 'exitPageUrl') {
                    $rowValues[$dimKey] = $exitPage['url'] ?? '';
                } elseif ($dimKey === 'exitPageTitle') {
                    $rowValues[$dimKey] = $exitPage['pageTitle'] ?? '';
                } else {
                    $value = $row->getColumn($dimKey);
                    if (is_array($value)) {
                        $value = json_encode($value);
                    }
                    $rowValues[$dimKey] = $value !== false ? $value : '';
                }
            }

            // Apply filters - skip row if it doesn't match
            if (!$this->rowMatchesFilters($rowValues, $filters)) {
                continue;
            }

            // Build output row with selected dimensions only
            $rowData = [];
            foreach ($dimensions as $dimension) {
                $rowData[] = $rowValues[$dimension] ?? '';
            }
            $csv[] = $this->csvEscapeRow($rowData);
        }

        return implode("\n", $csv);
    }

    /**
     * Check if a row matches all filters
     *
     * @param array $rowValues
     * @param array $filters
     * @return bool
     */
    private function rowMatchesFilters($rowValues, $filters)
    {
        if (empty($filters)) {
            return true;
        }

        foreach ($filters as $filter) {
            $dimension = $filter['dimension'] ?? '';
            $operator = $filter['operator'] ?? 'equals';
            $value = $filter['value'] ?? '';

            if (empty($dimension)) {
                continue;
            }

            $rowValue = (string)($rowValues[$dimension] ?? '');
            $filterValue = (string)$value;

            $matches = false;
            switch ($operator) {
                case 'equals':
                    $matches = ($rowValue === $filterValue);
                    break;
                case 'not_equals':
                    $matches = ($rowValue !== $filterValue);
                    break;
                case 'contains':
                    $matches = (stripos($rowValue, $filterValue) !== false);
                    break;
                case 'not_contains':
                    $matches = (stripos($rowValue, $filterValue) === false);
                    break;
                case 'starts_with':
                    $matches = (stripos($rowValue, $filterValue) === 0);
                    break;
                case 'ends_with':
                    $matches = (substr(strtolower($rowValue), -strlen($filterValue)) === strtolower($filterValue));
                    break;
                case 'regex':
                    $matches = (@preg_match('/' . $filterValue . '/i', $rowValue) === 1);
                    break;
                case 'not_regex':
                    $matches = (@preg_match('/' . $filterValue . '/i', $rowValue) !== 1);
                    break;
                case 'is_empty':
                    $matches = ($rowValue === '' || $rowValue === null);
                    break;
                case 'is_not_empty':
                    $matches = ($rowValue !== '' && $rowValue !== null);
                    break;
                default:
                    $matches = true;
            }

            // All filters must match (AND logic)
            if (!$matches) {
                return false;
            }
        }

        return true;
    }

    /**
     * Download feed data directly (returns CSV with proper headers)
     *
     * @param int $idFeed
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @param int $filterLimit
     */
    public function downloadFeed($idFeed, $period = 'day', $date = 'today', $segment = false, $filterLimit = 1000)
    {
        $model = new Model();
        $feed = $model->getFeed($idFeed);

        if (empty($feed)) {
            throw new \Exception('Feed not found');
        }

        Piwik::checkUserHasViewAccess($feed['idsite']);

        $csv = $this->exportFeed($idFeed, $period, $date, $segment, $filterLimit);

        $filename = Common::sanitizeInputValue($feed['name']);
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);
        $filename .= '_' . $date . '.csv';

        // Clear any existing output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }

        // Send download headers
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($csv));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $csv;
        flush();
        exit;
    }

    /**
     * Escape a row for CSV output
     *
     * @param array $row
     * @return string
     */
    private function csvEscapeRow($row)
    {
        $escaped = [];
        foreach ($row as $value) {
            if ($value === null) {
                $value = '';
            }
            $value = str_replace('"', '""', (string) $value);
            if (strpos($value, ',') !== false || strpos($value, '"') !== false || strpos($value, "\n") !== false) {
                $value = '"' . $value . '"';
            }
            $escaped[] = $value;
        }
        return implode(',', $escaped);
    }
}
