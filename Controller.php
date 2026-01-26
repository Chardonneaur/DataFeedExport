<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\DataFeedExport;

use Piwik\Common;
use Piwik\Piwik;
use Piwik\View;
use Piwik\Plugin\Controller as PluginController;

class Controller extends PluginController
{
    /**
     * Main page listing all feeds and allowing creation/editing
     */
    public function index()
    {
        Piwik::checkUserHasSomeViewAccess();

        $view = new View('@DataFeedExport/index');
        $this->setGeneralVariablesView($view);

        // Get idSite from the current context
        $idSite = Common::getRequestVar('idSite', $this->idSite ?? 1, 'int');
        $view->idSite = $idSite;

        return $view->render();
    }

    /**
     * Download a feed as CSV
     */
    public function download()
    {
        // Disable all error display immediately
        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');
        error_reporting(0);

        // Start output buffering to capture any warnings/errors
        ob_start();

        try {
            $idFeed = Common::getRequestVar('idFeed', 0, 'int');
            $period = Common::getRequestVar('period', 'day', 'string');
            $date = Common::getRequestVar('date', 'today', 'string');
            $segment = Common::getRequestVar('segment', false, 'string');
            $filterLimit = Common::getRequestVar('filter_limit', 1000, 'int');

            $api = API::getInstance();
            $model = new Model();
            $feed = $model->getFeed($idFeed);

            if (empty($feed)) {
                throw new \Exception('Feed not found');
            }

            Piwik::checkUserHasViewAccess($feed['idsite']);

            // Get CSV content (this may trigger warnings)
            $csv = $api->exportFeed($idFeed, $period, $date, $segment, $filterLimit);

            // Build filename
            $filename = Common::sanitizeInputValue($feed['name']);
            $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);
            $filename .= '_' . $date . '.csv';

            // Add UTF-8 BOM for Excel compatibility
            $csv = "\xEF\xBB\xBF" . $csv;

            // Clean ALL output buffers before sending headers
            while (@ob_get_level()) {
                @ob_end_clean();
            }

            // Ensure no previous output
            if (headers_sent($file, $line)) {
                throw new \Exception("Headers already sent in $file on line $line");
            }

            // Send HTTP headers for CSV download
            http_response_code(200);
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($csv));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            header('X-Robots-Tag: noindex, nofollow', true);

            // Output CSV content
            echo $csv;

            // Terminate script cleanly
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            exit(0);

        } catch (\Exception $e) {
            // Clean buffers before error response
            while (@ob_get_level()) {
                @ob_end_clean();
            }

            throw new \Exception('CSV export failed: ' . $e->getMessage());
        }
    }

    /**
     * Public download of a feed using security token (no authentication required)
     */
    public function publicDownload()
    {
        // Disable all error display immediately
        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');
        error_reporting(0);

        // Start output buffering to capture any warnings/errors
        ob_start();

        try {
            $token = Common::getRequestVar('token', '', 'string');
            $period = Common::getRequestVar('period', 'day', 'string');
            $date = Common::getRequestVar('date', 'today', 'string');
            $filterLimit = Common::getRequestVar('filter_limit', 1000, 'int');

            if (empty($token)) {
                throw new \Exception('Security token is required');
            }

            $model = new Model();
            $feed = $model->getFeedByToken($token);

            if (empty($feed)) {
                throw new \Exception('Invalid token or feed not found');
            }

            $api = API::getInstance();

            // Get CSV content using token-based export
            $csv = $api->exportFeedByToken($token, $period, $date, $filterLimit);

            // Build filename
            $filename = Common::sanitizeInputValue($feed['name']);
            $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);
            $filename .= '_' . $date . '.csv';

            // Add UTF-8 BOM for Excel compatibility
            $csv = "\xEF\xBB\xBF" . $csv;

            // Clean ALL output buffers before sending headers
            while (@ob_get_level()) {
                @ob_end_clean();
            }

            // Ensure no previous output
            if (headers_sent($file, $line)) {
                throw new \Exception("Headers already sent in $file on line $line");
            }

            // Send HTTP headers for CSV download
            http_response_code(200);
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($csv));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            header('X-Robots-Tag: noindex, nofollow', true);

            // Output CSV content
            echo $csv;

            // Terminate script cleanly
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            exit(0);

        } catch (\Exception $e) {
            // Clean buffers before error response
            while (@ob_get_level()) {
                @ob_end_clean();
            }

            http_response_code(403);
            header('Content-Type: text/plain');
            echo 'Error: ' . $e->getMessage();
            exit(1);
        }
    }
}
