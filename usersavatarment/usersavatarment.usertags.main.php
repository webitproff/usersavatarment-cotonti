<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=usertags.main
[END_COT_EXT]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.usertags.main.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.usertags.main.php
 * Purpose:  Hook for cot_getextplugins('usertags.main') in cot_generate_usertags() (system/functions.php): adds AVATAR, COVER, PHOTO ... , *_SRC, *_THUMB_SRC, *_HAS, *_COUNT and HEADER tags to every user tag set.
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
 * @var array $user_data
 * @var array $temp_array
 */

// cot_generate_usertags() scope: $user_data and $temp_array come from the caller
require_once cot_incfile('usersavatarment', 'plug');
require_once cot_incfile('usersavatarment', 'plug', 'resources');

$uamUid = is_array($user_data) ? (int) ($user_data['user_id'] ?? 0) : 0;
$uamName = is_array($user_data) ? (string) ($user_data['user_name'] ?? '') : '';
$uamTypes = cot_usersavatarment_types();
$uamRows = $uamUid > 0 ? cot_usersavatarment_user_rows($uamUid) : [];
$uamActive = $uamUid > 0 ? cot_usersavatarment_active($uamUid) : [];

$uamCount = [];
foreach ($uamRows as $uamRow) {
    $uamCount[$uamRow['uai_type']] = ($uamCount[$uamRow['uai_type']] ?? 0) + 1;
}

foreach ($uamTypes as $uamCode => $uamType) {
    $uamTag = strtoupper($uamCode);
    $uamImg = $uamActive[$uamCode] ?? null;
    $temp_array[$uamTag] = cot_usersavatarment_img($uamImg, $uamType, $uamName);
    $temp_array[$uamTag . '_SRC'] = $uamImg ? cot_usersavatarment_url($uamImg['uai_file']) : '';
    $temp_array[$uamTag . '_THUMB_SRC'] = $uamImg ? cot_usersavatarment_url($uamImg['uai_thumb'] !== '' ? $uamImg['uai_thumb'] : $uamImg['uai_file']) : '';
    $temp_array[$uamTag . '_HAS'] = $uamImg ? 1 : 0;
    $temp_array[$uamTag . '_COUNT'] = $uamCount[$uamCode] ?? 0;
}
$temp_array['HEADER'] = cot_usersavatarment_header($uamActive, $uamTypes, $uamName);

unset($uamUid, $uamName, $uamTypes, $uamRows, $uamActive, $uamCount, $uamRow, $uamCode, $uamType, $uamTag, $uamImg);
