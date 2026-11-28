<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=users.edit.tags
[END_COT_EXT]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.users.edit.tags.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.users.edit.tags.php
 * Purpose:  Hook for cot_getextplugins('users.edit.tags') in modules/users/inc/users.edit.php: assigns {USERS_EDIT_USERSAVATARMENT}, the upload widget for the edited user (administrators only, checked server-side on every request).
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
 * @var XTemplate $t
 * @var array $urr
 */

require_once cot_incfile('usersavatarment', 'plug');
require_once cot_incfile('usersavatarment', 'plug', 'resources');

$t->assign('USERS_EDIT_USERSAVATARMENT', cot_usersavatarment_widget((int) ($urr['user_id'] ?? 0), (string) ($urr['user_name'] ?? '')));
