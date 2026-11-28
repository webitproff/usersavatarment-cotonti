<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=users.details.tags
[END_COT_EXT]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.users.details.tags.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.users.details.tags.php
 * Purpose:  Hook for cot_getextplugins('users.details.tags') in modules/users/inc/users.details.php: assigns {USERS_DETAILS_<CODE>_GALLERY} (template from the plugin setting), _GALLERY_TILES and _GALLERY_CAROUSEL (e.g. {USERS_DETAILS_PHOTO_GALLERY_CAROUSEL}) for every type that holds several images.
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

foreach (cot_usersavatarment_types() as $uamCode => $uamType) {
    if ((int) $uamType['uat_max_items'] > 1) {
        $uamUid = (int) ($urr['user_id'] ?? 0);
        $uamName = (string) ($urr['user_name'] ?? '');
        $uamTag = 'USERS_DETAILS_' . strtoupper($uamCode) . '_GALLERY';
        $t->assign([
            $uamTag => cot_usersavatarment_gallery($uamUid, $uamCode, $uamName),                    // template from the plugin setting
            $uamTag . '_TILES' => cot_usersavatarment_gallery($uamUid, $uamCode, $uamName, 'tiles'),
            $uamTag . '_CAROUSEL' => cot_usersavatarment_gallery($uamUid, $uamCode, $uamName, 'carousel'),
        ]);
    }
}
unset($uamCode, $uamType, $uamUid, $uamName, $uamTag);
