<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=global
[END_COT_EXT]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.global.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.global.php
 * Purpose:  Global hook (system/common.php): loads the language file and HTML resources, adds the plugin CSS to public pages.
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

require_once cot_langfile('usersavatarment', 'plug');
require_once cot_incfile('usersavatarment', 'plug');
require_once cot_incfile('usersavatarment', 'plug', 'resources');

if (!defined('COT_ADMIN') && !COT_AJAX && (int) cot_usersavatarment_cfg('load_css', 1) === 1) {
    cot_usersavatarment_assets(false);
}
