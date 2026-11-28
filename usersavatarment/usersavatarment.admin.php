<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=tools
[END_COT_EXT]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.admin.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.admin.php
 * Purpose:  Hook for $hook = 'tools' (admin.php?m=other&p=usersavatarment): image types CRUD, statistics,
 *           server capabilities check (GD / Imagick / PHP limits), latest uploads moderation,
 *           orphan cleanup and import from the legacy "userimages" plugin.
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

(defined('COT_CODE') && defined('COT_ADMIN')) or die('Wrong URL.');

cot_block(cot_auth('plug', 'usersavatarment', 'A'));

require_once cot_incfile('usersavatarment', 'plug');
require_once cot_incfile('usersavatarment', 'plug', 'resources');
require_once cot_langfile('usersavatarment', 'plug');

$adminHelp = Cot::$L['usersavatarment_help'];
$adminTitle = Cot::$L['usersavatarment_title'];

cot_usersavatarment_assets(false);
cot_usersavatarment_seed_types();

$uamSelf = cot_url('admin', 'm=other&p=usersavatarment', '', true);
$uamAct = (string) cot_import('a', 'G', 'ALP');

/* === Hook === */
foreach (cot_getextplugins('usersavatarment.admin.first') as $pl) {
    include $pl;
}
/* ===== */

if ($uamAct !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cot_check_xp();

    $uamForm = static fn(): array => [
        'code' => (string) cot_import('uat_code', 'P', 'TXT'),
        'title' => (string) cot_import('uat_title', 'P', 'TXT'),
        'width' => (int) cot_import('uat_width', 'P', 'INT'),
        'height' => (int) cot_import('uat_height', 'P', 'INT'),
        'ratio' => (string) cot_import('uat_ratio', 'P', 'TXT'),
        'max_items' => (int) cot_import('uat_max_items', 'P', 'INT'),
        'shape' => (string) cot_import('uat_shape', 'P', 'TXT'),
        'minpx' => (int) cot_import('uat_minpx', 'P', 'INT'),
        'sort' => (int) cot_import('uat_sort', 'P', 'INT'),
        'enabled' => (int) cot_import('uat_enabled', 'P', 'INT'),
    ];

    switch ($uamAct) {
        case 'type_add':
        case 'type_edit':
            $uamErr = cot_usersavatarment_type_save($uamForm(), $uamAct === 'type_add');
            $uamErr === '' ? cot_message('usersavatarment_saved') : cot_error(cot_usersavatarment_msg($uamErr));
            break;

        case 'type_remove':
            $uamRemoved = cot_usersavatarment_type_remove(strtolower((string) cot_import('uat_code', 'P', 'TXT')));
            cot_message(sprintf(Cot::$L['usersavatarment_removed_n'], $uamRemoved), 'default', 'ok');
            break;

        case 'delete_image':
            $uamErr = cot_usersavatarment_delete((int) cot_import('uai_id', 'P', 'INT'));
            $uamErr === '' ? cot_message('usersavatarment_saved') : cot_error(cot_usersavatarment_msg($uamErr));
            break;

        case 'reorganize':
            $uamRe = cot_usersavatarment_reorganize((int) cot_import('after', 'P', 'INT'));
            cot_message(sprintf(Cot::$L['usersavatarment_reorg_result'], $uamRe['moved'], $uamRe['skipped']), 'default', 'ok');
            $_SESSION['uam_reorg_after'] = $uamRe['finished'] ? 0 : $uamRe['last'];
            break;

        case 'cleanup':
            cot_message(sprintf(Cot::$L['usersavatarment_removed_n'], cot_usersavatarment_cleanup_orphans()), 'default', 'ok');
            break;

        case 'import':
            $uamAfter = (int) cot_import('after', 'P', 'INT');
            $uamRes = cot_usersavatarment_import_legacy($uamAfter);
            cot_message(sprintf(Cot::$L['usersavatarment_import_result'], $uamRes['done'], $uamRes['skipped']), 'default', 'ok');
            $_SESSION['uam_import_after'] = $uamRes['finished'] ? 0 : $uamRes['last'];
            break;
    }
    cot_redirect($uamSelf);
}

$uamTt = new XTemplate(cot_tplfile('usersavatarment.admin', 'plug', true));

$uamOptions = static function (array $values, string $current, ?callable $label = null): string {
    $html = '';
    foreach ($values as $v) {
        $html .= '<option value="' . htmlspecialchars($v, ENT_QUOTES) . '"' . ($v === $current ? ' selected' : '') . '>'
            . htmlspecialchars($label ? $label($v) : $v, ENT_QUOTES) . '</option>';
    }
    return $html;
};
$uamShapes = ['circle', 'rounded', 'rect'];
$uamShapeLabel = static fn(string $s): string => Cot::$L['usersavatarment_shape_' . $s] ?? $s;
$uamRatioLabel = static fn(string $r): string => $r === 'free' ? (Cot::$L['usersavatarment_ratio_free'] ?? 'free') : $r;

foreach (cot_usersavatarment_types(true, true) as $uamCode => $uamType) {
    $uamTt->assign([
        'T_CODE' => htmlspecialchars($uamCode, ENT_QUOTES),
        'T_TITLE' => htmlspecialchars((string) $uamType['uat_title'], ENT_QUOTES),
        'T_WIDTH' => (int) $uamType['uat_width'],
        'T_HEIGHT' => (int) $uamType['uat_height'],
        'T_MAX' => (int) $uamType['uat_max_items'],
        'T_MINPX' => (int) $uamType['uat_minpx'],
        'T_SORT' => (int) $uamType['uat_sort'],
        'T_ENABLED_CHECKED' => (int) $uamType['uat_enabled'] === 1 ? ' checked' : '',
        'T_RATIO_OPTIONS' => $uamOptions(cot_usersavatarment_ratios(), (string) $uamType['uat_ratio'], $uamRatioLabel),
        'T_SHAPE_OPTIONS' => $uamOptions($uamShapes, (string) $uamType['uat_shape'], $uamShapeLabel),
        'T_COUNT' => (int) Cot::$db->query(
            'SELECT COUNT(*) FROM ' . Cot::$db->usersavatarment . ' WHERE uai_type = ?',
            [$uamCode]
        )->fetchColumn(),
        'T_ACTION' => cot_url('admin', 'm=other&p=usersavatarment&a=type_edit'),
        'T_REMOVE_ACTION' => cot_url('admin', 'm=other&p=usersavatarment&a=type_remove'),
    ]);
    $uamTt->parse('MAIN.TYPE');
}

// Statistics
$uamStat = Cot::$db->query(
    'SELECT COUNT(*) AS n, COALESCE(SUM(uai_size), 0) AS bytes, COALESCE(SUM(uai_origsize), 0) AS orig, COUNT(DISTINCT uai_userid) AS users FROM '
    . Cot::$db->usersavatarment
)->fetch();
$uamSaved = $uamStat['orig'] > 0 ? max(0, (int) round(100 - $uamStat['bytes'] / $uamStat['orig'] * 100)) : 0;
$uamMb = static fn($b): string => number_format($b / 1048576, 2, '.', ' ');

$uamTt->assign([
    'STAT_COUNT' => (int) $uamStat['n'],
    'STAT_USERS' => (int) $uamStat['users'],
    'STAT_MB' => $uamMb((int) $uamStat['bytes']),
    'STAT_SAVED' => $uamSaved,
]);

// Server capabilities
$uamGd = function_exists('gd_info') ? gd_info() : [];
$uamCaps = [
    ['GD + WebP', cot_usersavatarment_webp_supported(), (string) ($uamGd['GD Version'] ?? '-'), true],
    ['GD AVIF', function_exists('imagecreatefromavif'), '', false],
    ['Imagick (HEIC/HEIF)', cot_usersavatarment_imagick_ok('heic'), '', false],
    ['Imagick (AVIF/TIFF)', cot_usersavatarment_imagick_ok('avif') || cot_usersavatarment_imagick_ok('tiff'), '', false],
    ['EXIF (orientation)', function_exists('exif_read_data'), '', false],
    ['upload_max_filesize', cot_usersavatarment_ini_bytes(ini_get('upload_max_filesize')) < 0 || cot_usersavatarment_ini_bytes(ini_get('upload_max_filesize')) >= cot_usersavatarment_max_bytes(), (string) ini_get('upload_max_filesize'), true],
    ['post_max_size', cot_usersavatarment_ini_bytes(ini_get('post_max_size')) < 0 || cot_usersavatarment_ini_bytes(ini_get('post_max_size')) >= cot_usersavatarment_max_bytes(), (string) ini_get('post_max_size'), true],
    ['memory_limit', true, (string) ini_get('memory_limit'), false],
    [cot_usersavatarment_dir() . '/ writable', cot_usersavatarment_ensure_dir() && is_writable(cot_usersavatarment_root() . cot_usersavatarment_dir()), '', true],
];
foreach ($uamCaps as $uamCap) {
    $uamTt->assign([
        'CAP_LABEL' => htmlspecialchars($uamCap[0], ENT_QUOTES),
        'CAP_BADGE' => $uamCap[1]
            ? '<span class="badge text-bg-success">OK</span>'
            : ($uamCap[3]
                ? '<span class="badge text-bg-danger">' . htmlspecialchars(Cot::$L['usersavatarment_cap_fail'], ENT_QUOTES) . '</span>'
                : '<span class="badge text-bg-secondary">' . htmlspecialchars(Cot::$L['usersavatarment_cap_none'], ENT_QUOTES) . '</span>'),
        'CAP_VALUE' => htmlspecialchars($uamCap[2], ENT_QUOTES),
    ]);
    $uamTt->parse('MAIN.CAP');
}

// Latest uploads
$uamFilterUid = (int) cot_import('uid', 'G', 'INT');
$uamWhere = $uamFilterUid > 0 ? ' WHERE a.uai_userid = ' . $uamFilterUid : '';
$uamRecent = Cot::$db->query(
    'SELECT a.*, u.user_name FROM ' . Cot::$db->usersavatarment . ' a LEFT JOIN ' . Cot::$db->users
    . ' u ON u.user_id = a.uai_userid' . $uamWhere . ' ORDER BY a.uai_id DESC LIMIT 40'
)->fetchAll();
foreach ($uamRecent as $uamRow) {
    $uamTt->assign([
        'R_ID' => (int) $uamRow['uai_id'],
        'R_THUMB' => htmlspecialchars(cot_usersavatarment_url((string) ($uamRow['uai_thumb'] !== '' ? $uamRow['uai_thumb'] : $uamRow['uai_file'])), ENT_QUOTES),
        'R_URL' => htmlspecialchars(cot_usersavatarment_url((string) $uamRow['uai_file']), ENT_QUOTES),
        'R_USER_ID' => (int) $uamRow['uai_userid'],
        'R_USER' => htmlspecialchars((string) ($uamRow['user_name'] ?? '-'), ENT_QUOTES),
        'R_USER_URL' => cot_url('admin', 'm=other&p=usersavatarment&uid=' . (int) $uamRow['uai_userid']),
        'R_TYPE' => htmlspecialchars((string) $uamRow['uai_type'], ENT_QUOTES),
        'R_DIM' => (int) $uamRow['uai_width'] . '×' . (int) $uamRow['uai_height'],
        'R_KB' => number_format($uamRow['uai_size'] / 1024, 1, '.', ''),
        'R_ORIG_KB' => number_format($uamRow['uai_origsize'] / 1024, 0, '.', ''),
        'R_FMT' => htmlspecialchars((string) $uamRow['uai_origfmt'], ENT_QUOTES),
        'R_DATE' => cot_date('datetime_short', (int) $uamRow['uai_created']),
        'R_IP' => htmlspecialchars((string) $uamRow['uai_ip'], ENT_QUOTES),
        'R_ACTIVE' => (int) $uamRow['uai_active'],
        'R_ACTION' => cot_url('admin', 'm=other&p=usersavatarment&a=delete_image'),
    ]);
    $uamTt->parse('MAIN.RECENT');
}

$uamTt->assign([
    'FORM_ADD_ACTION' => cot_url('admin', 'm=other&p=usersavatarment&a=type_add'),
    'FORM_REORG_ACTION' => cot_url('admin', 'm=other&p=usersavatarment&a=reorganize'),
    'REORG_AFTER' => (int) ($_SESSION['uam_reorg_after'] ?? 0),
    'FORM_CLEANUP_ACTION' => cot_url('admin', 'm=other&p=usersavatarment&a=cleanup'),
    'FORM_IMPORT_ACTION' => cot_url('admin', 'm=other&p=usersavatarment&a=import'),
    'IMPORT_AFTER' => (int) ($_SESSION['uam_import_after'] ?? 0),
    'NEW_RATIO_OPTIONS' => $uamOptions(cot_usersavatarment_ratios(), '1:1', $uamRatioLabel),
    'NEW_SHAPE_OPTIONS' => $uamOptions($uamShapes, 'rounded', $uamShapeLabel),
    'FILTER_UID' => $uamFilterUid > 0 ? $uamFilterUid : '',
    'FILTER_RESET_URL' => $uamSelf,
    'WHITELIST' => htmlspecialchars(implode(', ', array_keys(cot_usersavatarment_formats()['whitelist'])), ENT_QUOTES),
    'BLACKLIST' => htmlspecialchars(implode(', ', cot_usersavatarment_formats()['blacklist']), ENT_QUOTES),
    'MAX_MB' => (int) round(cot_usersavatarment_max_bytes() / 1048576),
    'XP' => cot_xp(),
]);

cot_display_messages($uamTt);

/* === Hook === */
foreach (cot_getextplugins('usersavatarment.admin.tags') as $pl) {
    include $pl;
}
/* ===== */

$uamTt->parse('MAIN');
$pluginBody = $uamTt->text('MAIN');
