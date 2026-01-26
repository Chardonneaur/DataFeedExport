<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\DataFeedExport;

use Piwik\Common;
use Piwik\Db;
use Piwik\DbHelper;

class Model
{
    public static $rawPrefix = 'datafeed';
    private $table;

    public function __construct()
    {
        $this->table = Common::prefixTable(self::$rawPrefix);
    }

    public function getAllFeeds($idSite = null, $login = null)
    {
        $query = 'SELECT * FROM ' . $this->table . ' WHERE deleted = 0';
        $bind = [];

        if ($idSite !== null) {
            $query .= ' AND idsite = ?';
            $bind[] = $idSite;
        }

        if ($login !== null) {
            $query .= ' AND login = ?';
            $bind[] = $login;
        }

        $query .= ' ORDER BY name ASC';

        return Db::fetchAll($query, $bind);
    }

    public function getFeed($idFeed)
    {
        $query = 'SELECT * FROM ' . $this->table . ' WHERE idfeed = ? AND deleted = 0';
        return Db::fetchRow($query, [$idFeed]);
    }

    public function createFeed($feed)
    {
        $nextId = $this->getNextFeedId();
        $feed['idfeed'] = $nextId;
        $feed['ts_created'] = date('Y-m-d H:i:s');

        $this->getDb()->insert($this->table, $feed);

        return $nextId;
    }

    public function updateFeed($idFeed, $feed)
    {
        $idFeed = (int) $idFeed;
        $this->getDb()->update($this->table, $feed, "idfeed = " . $idFeed);
    }

    public function deleteFeed($idFeed)
    {
        $idFeed = (int) $idFeed;
        $this->getDb()->update($this->table, ['deleted' => 1], "idfeed = " . $idFeed);
    }

    public function deleteUserFeedsForSite($userLogin, $idSite)
    {
        $query = 'DELETE FROM ' . $this->table . ' WHERE login = ? AND idsite = ?';
        Db::query($query, [$userLogin, $idSite]);
    }

    private function getNextFeedId()
    {
        $db = $this->getDb();
        $idFeed = $db->fetchOne("SELECT max(idfeed) + 1 FROM " . $this->table);

        if ($idFeed == false) {
            $idFeed = 1;
        }

        return $idFeed;
    }

    private function getDb()
    {
        return Db::get();
    }

    public static function install()
    {
        $feedTable = "`idfeed` INT(11) NOT NULL AUTO_INCREMENT,
                      `idsite` INTEGER(11) NOT NULL,
                      `login` VARCHAR(100) NOT NULL,
                      `name` VARCHAR(255) NOT NULL,
                      `description` VARCHAR(500) NULL,
                      `dimensions` TEXT NOT NULL,
                      `filters` TEXT NULL,
                      `token` VARCHAR(64) NULL,
                      `ts_created` TIMESTAMP NULL,
                      `deleted` TINYINT(4) NOT NULL DEFAULT 0,
                      PRIMARY KEY (`idfeed`)";

        DbHelper::createTable(self::$rawPrefix, $feedTable);

        // Add columns if they don't exist (for upgrades)
        self::addFiltersColumnIfMissing();
        self::addTokenColumnIfMissing();
    }

    public static function addTokenColumnIfMissing()
    {
        $table = Common::prefixTable(self::$rawPrefix);
        try {
            $columns = Db::fetchAll("SHOW COLUMNS FROM " . $table . " LIKE 'token'");
            if (empty($columns)) {
                Db::exec("ALTER TABLE " . $table . " ADD COLUMN `token` VARCHAR(64) NULL AFTER `filters`");
            }
        } catch (\Exception $e) {
            // Table might not exist yet
        }
    }

    public function getFeedByToken($token)
    {
        if (empty($token)) {
            return null;
        }
        $query = 'SELECT * FROM ' . $this->table . ' WHERE token = ? AND deleted = 0';
        return Db::fetchRow($query, [$token]);
    }

    public static function generateToken()
    {
        return bin2hex(random_bytes(32));
    }

    public static function addFiltersColumnIfMissing()
    {
        $table = Common::prefixTable(self::$rawPrefix);
        try {
            $columns = Db::fetchAll("SHOW COLUMNS FROM " . $table . " LIKE 'filters'");
            if (empty($columns)) {
                Db::exec("ALTER TABLE " . $table . " ADD COLUMN `filters` TEXT NULL AFTER `dimensions`");
            }
        } catch (\Exception $e) {
            // Table might not exist yet
        }
    }

    public static function uninstall()
    {
        Db::dropTables(Common::prefixTable(self::$rawPrefix));
    }
}
