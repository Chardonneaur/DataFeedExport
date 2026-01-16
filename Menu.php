<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\DataFeedExport;

use Piwik\Menu\MenuAdmin;
use Piwik\Piwik;

class Menu extends \Piwik\Plugin\Menu
{
    public function configureAdminMenu(MenuAdmin $menu)
    {
        if (Piwik::hasUserSuperUserAccess()) {
            $menu->addPlatformItem(
                'Data Feed Export',
                $this->urlForAction('index'),
                $order = 40
            );
        } elseif (Piwik::isUserHasSomeViewAccess()) {
            $menu->addPlatformItem(
                'Data Feed Export',
                $this->urlForAction('index'),
                $order = 40
            );
        }
    }
}
