<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=ajax
[END_COT_EXT]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.ajax.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.ajax.php
 * Purpose:  Hook for $hook = 'ajax' in system/router/Router.php: index.php?r=usersavatarment&a=<action>. Delegates to cot_usersavatarment_ajax() (auth, rights, CSRF, JSON).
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

require_once cot_incfile('usersavatarment', 'plug');

cot_usersavatarment_ajax();
