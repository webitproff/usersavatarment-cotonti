/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.install.sql
 *
 * Path:     plugins/usersavatarment/setup/usersavatarment.install.sql
 * Purpose:  Creates the plugin tables. One user can own many rows (many images of many types).
 *           The core "users" table is NOT modified. The prefix "cot_" is replaced by the installer.
 *
 * Source and updates   https://github.com/webitproff/usersavatarment
 *
 * Date: Nov 27, 2026
 *
 * @package usersavatarment
 * @version 2.1.0
 * @author webitproff
 * @license BSD
 */

-- Image types: avatar, cover, photo ... (configured in the admin panel)
CREATE TABLE IF NOT EXISTS `cot_usersavatarment_types` (
  `uat_code` varchar(32) NOT NULL,
  `uat_title` varchar(64) NOT NULL DEFAULT '',
  `uat_width` smallint unsigned NOT NULL DEFAULT 400,
  `uat_height` smallint unsigned NOT NULL DEFAULT 400,
  `uat_ratio` varchar(8) NOT NULL DEFAULT '1:1',
  `uat_max_items` smallint unsigned NOT NULL DEFAULT 1,
  `uat_shape` varchar(10) NOT NULL DEFAULT 'rounded',
  `uat_minpx` smallint unsigned NOT NULL DEFAULT 64,
  `uat_sort` smallint NOT NULL DEFAULT 0,
  `uat_enabled` tinyint(1) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`uat_code`),
  KEY `uat_sort` (`uat_sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Images: userid -> many rows
CREATE TABLE IF NOT EXISTS `cot_usersavatarment` (
  `uai_id` int unsigned NOT NULL AUTO_INCREMENT,
  `uai_userid` int unsigned NOT NULL,
  `uai_type` varchar(32) NOT NULL,
  `uai_file` varchar(255) NOT NULL,
  `uai_thumb` varchar(255) NOT NULL DEFAULT '',
  `uai_width` smallint unsigned NOT NULL DEFAULT 0,
  `uai_height` smallint unsigned NOT NULL DEFAULT 0,
  `uai_size` int unsigned NOT NULL DEFAULT 0,
  `uai_origsize` int unsigned NOT NULL DEFAULT 0,
  `uai_origfmt` varchar(8) NOT NULL DEFAULT '',
  `uai_hash` char(40) NOT NULL DEFAULT '',
  `uai_alt` varchar(160) NOT NULL DEFAULT '',
  `uai_active` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `uai_sort` int NOT NULL DEFAULT 0,
  `uai_ip` varchar(45) NOT NULL DEFAULT '',
  `uai_created` int unsigned NOT NULL DEFAULT 0,
  `uai_updated` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`uai_id`),
  KEY `user_type` (`uai_userid`, `uai_type`, `uai_active`, `uai_sort`),
  KEY `uai_type` (`uai_type`),
  KEY `uai_created` (`uai_created`),
  KEY `user_hash` (`uai_userid`, `uai_type`, `uai_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
