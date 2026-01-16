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

class Controller extends \Piwik\Plugin\ControllerAdmin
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
        $idFeed = Common::getRequestVar('idFeed', 0, 'int');
        $period = Common::getRequestVar('period', 'day', 'string');
        $date = Common::getRequestVar('date', 'today', 'string');
        $segment = Common::getRequestVar('segment', false, 'string');
        $filterLimit = Common::getRequestVar('filter_limit', 1000, 'int');

        $api = API::getInstance();
        $api->downloadFeed($idFeed, $period, $date, $segment, $filterLimit);
    }
}
