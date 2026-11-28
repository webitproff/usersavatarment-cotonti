/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.uninstall.sql
 *
 * Path:     plugins/usersavatarment/setup/usersavatarment.uninstall.sql
 * Purpose:  Removes the plugin tables. Image files in the upload directory are kept on purpose
 *           (delete datas/usersavatarment manually if you do not need them).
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

DROP TABLE IF EXISTS `cot_usersavatarment`;
DROP TABLE IF EXISTS `cot_usersavatarment_types`;
