<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=users.edit.delete.done
[END_COT_EXT]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.users.delete.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.users.delete.php
 * Purpose:  Hook for cot_getextplugins('users.edit.delete.done') in modules/users/inc/users.edit.php: removes the images (files and rows) of a deleted user. The admin tool can also clean orphans left by other deletion paths.
 *
 * Source and updates   https://github.com/webitproff/usersavatarment-cotonti
 *
 * Date: Nov 27, 2026
 *
 * @package usersavatarment
 * @version 2.1.0
 * @author webitproff
 * @copyright Copyright (c) webitproff 2026 | https://github.com/webitproff
 * @license BSD
 */

defined('COT_CODE') or die('Wrong URL');

/**
 * @var int $id Deleted user id
 */

require_once cot_incfile('usersavatarment', 'plug');

if (!empty($id) && (int) $id > 0) {
    cot_usersavatarment_delete_user((int) $id);
}
