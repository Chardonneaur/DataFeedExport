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

        return $feed;
    }

    /**
     * Create a new feed
     *
     * @param int $idSite
     * @param string $name
     * @param array|string $dimensions Array or JSON string of dimensions
     * @param string $description
     * @return int Feed ID
     */
    public function createFeed($idSite, $name, $dimensions = null, $description = '')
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

        $model = new Model();
        $idFeed = $model->createFeed([
            'idsite' => $idSite,
            'login' => Piwik::getCurrentUserLogin(),
            'name' => $name,
            'description' => $description,
            'dimensions' => json_encode($dimensions),
        ]);

        return $idFeed;
    }

    /**
     * Update an existing feed
     *
     * @param int $idFeed
     * @param string $name
     * @param array|string $dimensions Array or JSON string of dimensions
     * @param string $description
     * @return bool
     */
    public function updateFeed($idFeed, $name, $dimensions, $description = '')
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

        $model->updateFeed($idFeed, [
            'name' => $name,
            'description' => $description,
            'dimensions' => json_encode($dimensions),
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

        // Get visit log data
        $visits = Request::processRequest('Live.getLastVisitsDetails', [
            'idSite' => $feed['idsite'],
            'period' => $period,
            'date' => $date,
            'segment' => $segment,
            'filter_limit' => $filterLimit,
            'doNotFetchActions' => true,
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
            $rowData = [];
            foreach ($dimensions as $dimension) {
                $value = $row->getColumn($dimension);
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $rowData[] = $value !== false ? $value : '';
            }
            $csv[] = $this->csvEscapeRow($rowData);
        }

        return implode("\n", $csv);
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

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $csv;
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
