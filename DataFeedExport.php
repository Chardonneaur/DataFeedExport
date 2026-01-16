<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\DataFeedExport;

use Piwik\Plugin;

class DataFeedExport extends Plugin
{
    public function install()
    {
        Model::install();
    }

    public function uninstall()
    {
        Model::uninstall();
    }
}
