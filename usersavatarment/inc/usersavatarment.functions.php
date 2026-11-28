<?php
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.functions.php
 *
 * Path:     plugins/usersavatarment/inc/usersavatarment.functions.php
 * Purpose:  Core plugin functions: settings, image types, DB access (tables cot_usersavatarment and
 *           cot_usersavatarment_types), upload / delete / reorder / primary / caption services, access control,
 *           rate limiting, AJAX dispatcher, HTML builders for template tags and the profile widget.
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

require_once cot_incfile('usersavatarment', 'plug', 'image');

Cot::$db->registerTable('usersavatarment');
Cot::$db->registerTable('usersavatarment_types');

/* ============================================================================
 * Settings and helpers
 * ========================================================================== */

/**
 * Plugin setting with a default value.
 *
 * @param mixed $default
 * @return mixed
 */
function cot_usersavatarment_cfg(string $key, $default = null)
{
    return Cot::$cfg['plugin']['usersavatarment'][$key] ?? $default;
}

/**
 * Maximum accepted upload size in bytes (never bigger than the PHP limits can deliver, see cot_usersavatarment_php_limit()).
 */
function cot_usersavatarment_max_bytes(): int
{
    return max(1, (int) cot_usersavatarment_cfg('max_upload_mb', 12)) * 1024 * 1024;
}

/**
 * The effective PHP upload limit in bytes (min of upload_max_filesize and post_max_size), -1 if unlimited.
 */
function cot_usersavatarment_php_limit(): int
{
    $a = cot_usersavatarment_ini_bytes(ini_get('upload_max_filesize'));
    $b = cot_usersavatarment_ini_bytes(ini_get('post_max_size'));
    if ($a < 0) {
        return $b;
    }
    if ($b < 0) {
        return $a;
    }
    return min($a, $b);
}

/**
 * Relative upload directory without a trailing slash (sanitised: letters, digits, "_", "-", "/").
 */
function cot_usersavatarment_dir(): string
{
    $dir = (string) cot_usersavatarment_cfg('upload_dir', 'datas/usersavatarment');
    $dir = trim(preg_replace('#[^a-zA-Z0-9_/\-]#', '', $dir), '/');
    $dir = preg_replace('#/{2,}#', '/', $dir);
    if ($dir === '' || str_contains($dir, '..')) {
        $dir = 'datas/usersavatarment';
    }
    return $dir;
}

/**
 * Absolute path of the site root.
 */
function cot_usersavatarment_root(): string
{
    $root = Cot::$sys['baseDir'] ?? '';
    return $root !== '' ? rtrim((string) $root, '/\\') . '/' : '';
}

/**
 * Creates the upload directory and protects it (no script execution, no directory listing).
 */
function cot_usersavatarment_ensure_dir(): bool
{
    $abs = cot_usersavatarment_root() . cot_usersavatarment_dir();
    if (!is_dir($abs) && !@mkdir($abs, (int) (Cot::$cfg['dir_perms'] ?? 0755), true) && !is_dir($abs)) {
        return false;
    }
    $htaccess = $abs . '/.htaccess';
    if (!is_file($htaccess)) {
        $rules = "# usersavatarment: only static WebP images are served from here\n"
            . "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_php.c>\n  php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php7.c>\n  php_flag engine off\n</IfModule>\n"
            . "RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar\n"
            . "<FilesMatch \"(?i)\\.(php[0-9]?|phtml|phar|pht|cgi|pl|py|sh|html?|js|svg)$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n"
            . "</FilesMatch>\n"
            . "<IfModule mod_headers.c>\n  Header set X-Content-Type-Options \"nosniff\"\n"
            . "  Header set Cache-Control \"public, max-age=31536000, immutable\"\n</IfModule>\n";
        @file_put_contents($htaccess, $rules);
    }
    if (!is_file($abs . '/index.html')) {
        @file_put_contents($abs . '/index.html', '<!DOCTYPE html><title>403</title>');
    }
    return true;
}

/**
 * Checks that a stored relative path is a WebP inside the upload directory (protects unlink() from tampered data).
 */
function cot_usersavatarment_safe_rel(string $path): bool
{
    return $path !== ''
        && !str_contains($path, '..')
        && !str_contains($path, "\0")
        && preg_match('#^[a-zA-Z0-9_/\-]+\.webp$#', $path) === 1
        && str_starts_with($path, cot_usersavatarment_dir() . '/');
}

/**
 * Relative directory (with a trailing slash) of a user's images of one type:
 * <upload_dir>/<type>/<uid div 1000>/<uid>/   e.g. datas/usersavatarment/avatar/0/2/
 * The thousand-bucket keeps the number of directories per level small on big sites,
 * the per-user folder keeps the number of files per directory small (a few per user, not thousands).
 */
function cot_usersavatarment_user_dir(int $uid, string $typeCode): string
{
    return cot_usersavatarment_dir() . '/' . $typeCode . '/' . (int) floor($uid / 1000) . '/' . $uid . '/';
}

/**
 * Deletes a stored file by its relative path (only if the path is safe) and removes the user / bucket
 * folders that became empty (rmdir fails silently while they still contain files).
 */
function cot_usersavatarment_unlink(string $rel): void
{
    if ($rel === '' || !cot_usersavatarment_safe_rel($rel)) {
        return;
    }
    $root = cot_usersavatarment_root();
    $abs = $root . $rel;
    if (is_file($abs)) {
        @unlink($abs);
    }
    $dir = dirname($rel);
    for ($i = 0; $i < 2 && preg_match('/^\d+$/', basename($dir)); $i++) {
        if (!@rmdir($root . $dir)) {
            break;
        }
        $dir = dirname($dir);
    }
}

/**
 * Public URL of a stored file.
 */
function cot_usersavatarment_url(string $rel): string
{
    return $rel === '' ? '' : (defined('COT_SITE_URI') ? COT_SITE_URI : '/') . $rel;
}

/**
 * Localised message for an error / info code. Extra arguments are passed to sprintf().
 */
function cot_usersavatarment_msg(string $code, array $args = []): string
{
    $key = 'usersavatarment_err_' . $code;
    $text = Cot::$L[$key] ?? (Cot::$L['usersavatarment_err_unknown'] ?? 'Error');
    return $args ? vsprintf($text, $args) : $text;
}

/* ============================================================================
 * Image types
 * ========================================================================== */

/**
 * Allowed aspect ratios in the admin panel and in the crop dialog.
 *
 * @return string[]
 */
function cot_usersavatarment_ratios(): array
{
    return ['free', '1:1', '4:5', '3:4', '2:3', '5:4', '4:3', '3:2', '16:10', '16:9', '2:1', '3:1', '16:5', '21:9'];
}

/**
 * Inserts the default types when the types table is empty.
 */
function cot_usersavatarment_seed_types(): void
{
    $count = (int) Cot::$db->query('SELECT COUNT(*) FROM ' . Cot::$db->usersavatarment_types)->fetchColumn();
    if ($count > 0) {
        return;
    }
    $defaults = [
        ['avatar', 'Avatar', 400, 400, '1:1', 1, 'circle', 128, 10],
        ['cover', 'Profile cover', 1600, 500, '16:5', 1, 'rect', 600, 20],
        ['photo', 'Photos', 1600, 1600, 'free', 12, 'rounded', 100, 30],
    ];
    foreach ($defaults as $d) {
        Cot::$db->insert(Cot::$db->usersavatarment_types, [
            'uat_code' => $d[0], 'uat_title' => $d[1], 'uat_width' => $d[2], 'uat_height' => $d[3],
            'uat_ratio' => $d[4], 'uat_max_items' => $d[5], 'uat_shape' => $d[6], 'uat_minpx' => $d[7],
            'uat_sort' => $d[8], 'uat_enabled' => 1,
        ]);
    }
}

/**
 * Image types keyed by code.
 *
 * @return array<string, array<string, mixed>>
 */
function cot_usersavatarment_types(bool $all = false, bool $refresh = false): array
{
    static $cache = [];
    $k = $all ? 'all' : 'on';
    if (isset($cache[$k]) && !$refresh) {
        return $cache[$k];
    }
    $sql = 'SELECT * FROM ' . Cot::$db->usersavatarment_types . ($all ? '' : ' WHERE uat_enabled = 1')
        . ' ORDER BY uat_sort ASC, uat_code ASC';
    $types = [];
    try {
        foreach (Cot::$db->query($sql)->fetchAll() as $row) {
            $types[$row['uat_code']] = $row;
        }
    } catch (Throwable $e) {
        $types = [];
    }

    return $cache[$k] = $types;
}

/**
 * Human title of a type: localised if the language file has "usersavatarment_type_<code>", otherwise from the DB.
 */
function cot_usersavatarment_type_title(array $type): string
{
    return Cot::$L['usersavatarment_type_' . $type['uat_code']] ?? (string) $type['uat_title'];
}

/**
 * Validates and saves an image type from admin form data.
 *
 * @param array<string, mixed> $d
 * @return string '' on success or an error code
 */
function cot_usersavatarment_type_save(array $d, bool $isNew): string
{
    $code = strtolower((string) ($d['code'] ?? ''));
    if (!preg_match('/^[a-z][a-z0-9_]{1,31}$/', $code)) {
        return 'type_code';
    }
    $ratio = (string) ($d['ratio'] ?? 'free');
    if (!in_array($ratio, cot_usersavatarment_ratios(), true)) {
        return 'type_ratio';
    }
    $shape = in_array($d['shape'] ?? '', ['circle', 'rounded', 'rect'], true) ? $d['shape'] : 'rounded';
    $title = trim(mb_substr(strip_tags((string) ($d['title'] ?? '')), 0, 64));
    $row = [
        'uat_title' => $title !== '' ? $title : $code,
        'uat_width' => max(32, min(4096, (int) ($d['width'] ?? 400))),
        'uat_height' => max(32, min(4096, (int) ($d['height'] ?? 400))),
        'uat_ratio' => $ratio,
        'uat_max_items' => max(1, min(100, (int) ($d['max_items'] ?? 1))),
        'uat_shape' => $shape,
        'uat_minpx' => max(16, min(2048, (int) ($d['minpx'] ?? 64))),
        'uat_sort' => max(-999, min(999, (int) ($d['sort'] ?? 0))),
        'uat_enabled' => !empty($d['enabled']) ? 1 : 0,
    ];

    $exists = (int) Cot::$db->query(
        'SELECT COUNT(*) FROM ' . Cot::$db->usersavatarment_types . ' WHERE uat_code = ?',
        [$code]
    )->fetchColumn() > 0;

    if ($isNew) {
        if ($exists) {
            return 'type_exists';
        }
        $row['uat_code'] = $code;
        Cot::$db->insert(Cot::$db->usersavatarment_types, $row);
    } else {
        if (!$exists) {
            return 'bad_type';
        }
        Cot::$db->update(Cot::$db->usersavatarment_types, $row, 'uat_code = ?', [$code]);
    }
    cot_usersavatarment_types(true, true);
    cot_usersavatarment_types(false, true);

    return '';
}

/**
 * Removes a type together with ALL its images (files and rows).
 */
function cot_usersavatarment_type_remove(string $code): int
{
    $removed = 0;
    $rows = Cot::$db->query(
        'SELECT * FROM ' . Cot::$db->usersavatarment . ' WHERE uai_type = ?',
        [$code]
    )->fetchAll();
    foreach ($rows as $row) {
        cot_usersavatarment_unlink((string) $row['uai_file']);
        cot_usersavatarment_unlink((string) $row['uai_thumb']);
        $removed++;
    }
    Cot::$db->delete(Cot::$db->usersavatarment, 'uai_type = ?', [$code]);
    Cot::$db->delete(Cot::$db->usersavatarment_types, 'uat_code = ?', [$code]);
    cot_usersavatarment_types(true, true);
    cot_usersavatarment_types(false, true);

    return $removed;
}

/* ============================================================================
 * Images in DB
 * ========================================================================== */

/**
 * Request-level cache of all image rows per user.
 *
 * @param int|null $uid
 * @param array<int, array<int, array<string, mixed>>>|null $set
 * @return array<int, array<int, array<string, mixed>>>|array<int, array<string, mixed>>
 */
function cot_usersavatarment_cache(?int $uid = null, ?array $set = null, bool $forget = false): array
{
    static $cache = [];
    if ($uid !== null && $forget) {
        unset($cache[$uid]);
    }
    if ($uid !== null && $set !== null) {
        $cache[$uid] = $set;
    }
    return $uid === null ? $cache : ($cache[$uid] ?? []);
}

/**
 * All image rows of a user, ordered: primary first, then by sort. One query per user per request.
 *
 * @return array<int, array<string, mixed>>
 */
function cot_usersavatarment_user_rows(int $uid): array
{
    $all = cot_usersavatarment_cache();
    if (isset($all[$uid])) {
        return $all[$uid];
    }
    $rows = Cot::$db->query(
        'SELECT * FROM ' . Cot::$db->usersavatarment
        . ' WHERE uai_userid = ? ORDER BY uai_type ASC, uai_active DESC, uai_sort ASC, uai_id ASC',
        [$uid]
    )->fetchAll();
    cot_usersavatarment_cache($uid, $rows);

    return $rows;
}

/**
 * Loads rows for many users with ONE query (use it before rendering long lists to avoid one query per user).
 *
 * @param int[] $ids
 */
function cot_usersavatarment_prefetch(array $ids): void
{
    $cached = cot_usersavatarment_cache();
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $i): bool => $i > 0 && !isset($cached[$i]))));
    if (!$ids) {
        return;
    }
    foreach (array_chunk($ids, 500) as $chunk) {
        $in = implode(',', $chunk);
        $by = array_fill_keys($chunk, []);
        $sql = 'SELECT * FROM ' . Cot::$db->usersavatarment . " WHERE uai_userid IN ($in)"
            . ' ORDER BY uai_userid ASC, uai_type ASC, uai_active DESC, uai_sort ASC, uai_id ASC';
        foreach (Cot::$db->query($sql)->fetchAll() as $row) {
            $by[(int) $row['uai_userid']][] = $row;
        }
        foreach ($by as $uid => $rows) {
            cot_usersavatarment_cache((int) $uid, $rows);
        }
    }
}

/**
 * Rows of one type for a user.
 *
 * @return array<int, array<string, mixed>>
 */
function cot_usersavatarment_rows_of(int $uid, string $type): array
{
    return array_values(array_filter(
        cot_usersavatarment_user_rows($uid),
        static fn(array $r): bool => $r['uai_type'] === $type
    ));
}

/**
 * The primary (active) image per type for a user.
 *
 * @return array<string, array<string, mixed>>
 */
function cot_usersavatarment_active(int $uid): array
{
    $out = [];
    foreach (cot_usersavatarment_user_rows($uid) as $row) {
        if ((int) $row['uai_active'] === 1 && !isset($out[$row['uai_type']])) {
            $out[$row['uai_type']] = $row;
        }
    }
    return $out;
}

/**
 * Row -> array for JSON and templates.
 *
 * @param array<string, mixed> $r
 * @return array<string, mixed>
 */
function cot_usersavatarment_public(array $r): array
{
    return [
        'id' => (int) $r['uai_id'],
        'type' => (string) $r['uai_type'],
        'url' => cot_usersavatarment_url((string) $r['uai_file']),
        'thumb' => cot_usersavatarment_url((string) ($r['uai_thumb'] !== '' ? $r['uai_thumb'] : $r['uai_file'])),
        'w' => (int) $r['uai_width'],
        'h' => (int) $r['uai_height'],
        'size' => (int) $r['uai_size'],
        'orig' => (int) $r['uai_origsize'],
        'alt' => (string) $r['uai_alt'],
        'active' => (int) $r['uai_active'] === 1,
        'created' => (int) $r['uai_created'],
    ];
}

/**
 * Is the current user allowed to manage images of $uid?
 */
function cot_usersavatarment_can_manage(int $uid): bool
{
    $me = (int) (Cot::$usr['id'] ?? 0);
    if ($me < 1 || $uid < 1) {
        return false;
    }
    if (!cot_auth('plug', 'usersavatarment', 'W')) {
        return false;
    }
    return $uid === $me || cot_auth('users', 'a', 'A');
}

/**
 * Deletes one image (files + row) and promotes another image to primary if needed. Ownership is checked.
 *
 * @return string '' on success or an error code
 */
function cot_usersavatarment_delete(int $id, bool $skipRights = false): string
{
    $row = Cot::$db->query('SELECT * FROM ' . Cot::$db->usersavatarment . ' WHERE uai_id = ?', [$id])->fetch();
    if (!$row) {
        return 'not_found';
    }
    $uid = (int) $row['uai_userid'];
    if (!$skipRights && !cot_usersavatarment_can_manage($uid)) {
        return 'forbidden';
    }

    cot_usersavatarment_unlink((string) $row['uai_file']);
    cot_usersavatarment_unlink((string) $row['uai_thumb']);
    Cot::$db->delete(Cot::$db->usersavatarment, 'uai_id = ?', [$id]);

    if ((int) $row['uai_active'] === 1) {
        $next = Cot::$db->query(
            'SELECT uai_id FROM ' . Cot::$db->usersavatarment
            . ' WHERE uai_userid = ? AND uai_type = ? ORDER BY uai_sort ASC, uai_id ASC LIMIT 1',
            [$uid, $row['uai_type']]
        )->fetchColumn();
        if ($next) {
            Cot::$db->update(Cot::$db->usersavatarment, ['uai_active' => 1], 'uai_id = ?', [(int) $next]);
        }
    }
    cot_usersavatarment_cache($uid, null, true);

    /* === Hook === */
    foreach (cot_getextplugins('usersavatarment.delete.done') as $pl) {
        include $pl;
    }
    /* ===== */

    return '';
}

/**
 * Deletes all images of a user (used when the user account is deleted).
 */
function cot_usersavatarment_delete_user(int $uid): int
{
    $n = 0;
    foreach (Cot::$db->query('SELECT uai_id FROM ' . Cot::$db->usersavatarment . ' WHERE uai_userid = ?', [$uid])->fetchAll(PDO::FETCH_COLUMN) as $id) {
        if (cot_usersavatarment_delete((int) $id, true) === '') {
            $n++;
        }
    }
    return $n;
}

/**
 * Makes an image the primary one of its type (for galleries).
 *
 * @return string '' on success or an error code
 */
function cot_usersavatarment_set_primary(int $id): string
{
    $row = Cot::$db->query('SELECT * FROM ' . Cot::$db->usersavatarment . ' WHERE uai_id = ?', [$id])->fetch();
    if (!$row) {
        return 'not_found';
    }
    $uid = (int) $row['uai_userid'];
    if (!cot_usersavatarment_can_manage($uid)) {
        return 'forbidden';
    }
    Cot::$db->update(Cot::$db->usersavatarment, ['uai_active' => 0], 'uai_userid = ? AND uai_type = ?', [$uid, $row['uai_type']]);
    Cot::$db->update(Cot::$db->usersavatarment, ['uai_active' => 1, 'uai_updated' => (int) Cot::$sys['now']], 'uai_id = ?', [$id]);
    cot_usersavatarment_cache($uid, null, true);

    return '';
}

/**
 * Saves a new order of the images of one type. All ids must belong to the user and the type.
 *
 * @param int[] $ids
 * @return string '' on success or an error code
 */
function cot_usersavatarment_reorder(int $uid, string $type, array $ids): string
{
    if (!cot_usersavatarment_can_manage($uid)) {
        return 'forbidden';
    }
    $ids = array_values(array_unique(array_map('intval', $ids)));
    $own = Cot::$db->query(
        'SELECT uai_id FROM ' . Cot::$db->usersavatarment . ' WHERE uai_userid = ? AND uai_type = ?',
        [$uid, $type]
    )->fetchAll(PDO::FETCH_COLUMN);
    $own = array_map('intval', $own);
    sort($own);
    $check = $ids;
    sort($check);
    if (!$ids || $own !== $check) {
        return 'bad_order';
    }
    foreach ($ids as $i => $id) {
        Cot::$db->update(Cot::$db->usersavatarment, ['uai_sort' => ($i + 1) * 10], 'uai_id = ? AND uai_userid = ?', [$id, $uid]);
    }
    cot_usersavatarment_cache($uid, null, true);

    return '';
}

/**
 * Saves a caption (alt text) of an image.
 *
 * @return string '' on success or an error code
 */
function cot_usersavatarment_set_caption(int $id, string $alt): string
{
    $row = Cot::$db->query('SELECT uai_userid FROM ' . Cot::$db->usersavatarment . ' WHERE uai_id = ?', [$id])->fetch();
    if (!$row) {
        return 'not_found';
    }
    if (!cot_usersavatarment_can_manage((int) $row['uai_userid'])) {
        return 'forbidden';
    }
    $alt = preg_replace('/[\x00-\x1F\x7F]/u', '', strip_tags($alt)) ?? '';
    $alt = trim(mb_substr($alt, 0, 160));
    Cot::$db->update(Cot::$db->usersavatarment, ['uai_alt' => $alt, 'uai_updated' => (int) Cot::$sys['now']], 'uai_id = ?', [$id]);
    cot_usersavatarment_cache((int) $row['uai_userid'], null, true);

    return '';
}

/* ============================================================================
 * Upload
 * ========================================================================== */

/**
 * Per-user rate limit: DB rows of the last hour + a session window (the DB part alone could be bypassed
 * by upload/delete loops, the session part alone by new sessions).
 */
function cot_usersavatarment_rate_ok(int $uid): bool
{
    $limit = (int) cot_usersavatarment_cfg('uploads_per_hour', 30);
    if ($limit <= 0) {
        return true;
    }
    $now = (int) Cot::$sys['now'];
    $db = (int) Cot::$db->query(
        'SELECT COUNT(*) FROM ' . Cot::$db->usersavatarment . ' WHERE uai_userid = ? AND uai_created > ?',
        [$uid, $now - 3600]
    )->fetchColumn();
    if ($db >= $limit) {
        return false;
    }
    $win = array_filter((array) ($_SESSION['uam_uploads'] ?? []), static fn($t): bool => (int) $t > $now - 3600);
    if (count($win) >= $limit) {
        $_SESSION['uam_uploads'] = array_values($win);
        return false;
    }
    $win[] = $now;
    $_SESSION['uam_uploads'] = array_values($win);

    return true;
}

/**
 * Processes a file that is already on disk: validates, decodes, crops, converts to WebP, stores, inserts the row.
 * The caller is responsible for rights and the CSRF token. The source file is never stored.
 *
 * @param array{crop?:array,check_rate?:bool} $opts
 * @return array{ok:bool,error?:string,args?:array,row?:array,duplicate?:bool}
 */
function cot_usersavatarment_ingest(int $uid, string $typeCode, string $path, string $origName, array $opts = []): array
{
    $opts += ['crop' => [], 'check_rate' => true];
    $fail = static fn(string $e, array $a = []): array => ['ok' => false, 'error' => $e, 'args' => $a];

    $types = cot_usersavatarment_types();
    if (!isset($types[$typeCode])) {
        return $fail('bad_type');
    }
    $type = $types[$typeCode];

    $size = (int) @filesize($path);
    if ($size <= 0) {
        return $fail('no_file');
    }
    $maxBytes = cot_usersavatarment_max_bytes();
    if ($size > $maxBytes) {
        return $fail('too_large_cfg', [(int) round($maxBytes / 1048576)]);
    }
    $nameError = cot_usersavatarment_validate_name($origName);
    if ($nameError !== '') {
        return $fail($nameError);
    }
    $fmt = cot_usersavatarment_sniff($path);
    if ($fmt === '' || !in_array($fmt, cot_usersavatarment_allowed_formats(), true)) {
        return $fail('bad_format');
    }
    if (!cot_usersavatarment_webp_supported()) {
        return $fail('no_webp');
    }
    if ($fmt === 'heic' && !cot_usersavatarment_imagick_ok('heic')) {
        return $fail('heic_unsupported');
    }
    if (!cot_usersavatarment_ensure_dir()) {
        return $fail('save_failed');
    }

    $lock = 'uam_' . $uid;
    $locked = (bool) Cot::$db->query('SELECT GET_LOCK(?, 8)', [$lock])->fetchColumn();
    if (!$locked) {
        return $fail('busy');
    }
    $written = [];
    try {
        if ($opts['check_rate'] && !cot_usersavatarment_rate_ok($uid)) {
            return $fail('rate');
        }

        $single = (int) $type['uat_max_items'] <= 1;
        cot_usersavatarment_cache($uid, null, true);
        $existing = (array) Cot::$db->query(
            'SELECT * FROM ' . Cot::$db->usersavatarment . ' WHERE uai_userid = ? AND uai_type = ? ORDER BY uai_active DESC, uai_sort ASC',
            [$uid, $typeCode]
        )->fetchAll();
        if (!$single && count($existing) >= (int) $type['uat_max_items']) {
            return $fail('quota', [(int) $type['uat_max_items']]);
        }

        $dim = cot_usersavatarment_probe($path, $fmt);
        if ($dim === null) {
            return $fail('corrupt');
        }
        $maxPx = (int) cot_usersavatarment_cfg('max_megapixels', 64) * 1000000;
        if ($dim[0] * $dim[1] > $maxPx) {
            return $fail('too_many_pixels', [(int) cot_usersavatarment_cfg('max_megapixels', 64)]);
        }
        // the minimum applies to the LONGEST side: a 16:5 cover is only 500 px tall after cropping
        if (max($dim) < (int) $type['uat_minpx']) {
            return $fail('too_small', [(int) $type['uat_minpx']]);
        }
        if (!cot_usersavatarment_ensure_memory($dim[0], $dim[1])) {
            return $fail('too_many_pixels', [(int) cot_usersavatarment_cfg('max_megapixels', 64)]);
        }

        $src = cot_usersavatarment_load($path, $fmt);
        if ($src === null) {
            return $fail('corrupt');
        }
        $crop = [];
        foreach (['x', 'y', 'w', 'h'] as $k) {
            $crop[$k] = (int) ($opts['crop'][$k] ?? 0);
        }
        $main = cot_usersavatarment_fit($src, $type, $crop);
        unset($src);

        $quality = (int) cot_usersavatarment_cfg('webp_quality', 82);
        $maxKb = max(50, (int) cot_usersavatarment_cfg('max_output_kb', 600));
        $bin = cot_usersavatarment_encode($main, $quality, $maxKb * 1024);
        if ($bin === '') {
            return $fail('save_failed');
        }
        $hash = sha1($bin);

        foreach ($existing as $e) {
            if (hash_equals((string) $e['uai_hash'], $hash)) {
                return ['ok' => true, 'duplicate' => true, 'row' => $e];
            }
        }

        $stem = cot_usersavatarment_user_dir($uid, $typeCode) . $uid . '-' . bin2hex(random_bytes(8));
        $relMain = $stem . '.webp';
        $relThumb = '';
        if (!cot_usersavatarment_write(cot_usersavatarment_root() . $relMain, $bin)) {
            return $fail('save_failed');
        }
        $written[] = $relMain;

        $thumb = cot_usersavatarment_thumb($main, (int) cot_usersavatarment_cfg('thumb_size', 320));
        if ($thumb !== null) {
            $tbin = cot_usersavatarment_encode($thumb, max(60, $quality - 4), 150 * 1024);
            if ($tbin !== '' && cot_usersavatarment_write(cot_usersavatarment_root() . $stem . '-t.webp', $tbin)) {
                $relThumb = $stem . '-t.webp';
                $written[] = $relThumb;
            }
        }

        $now = (int) Cot::$sys['now'];
        $sortMax = (int) Cot::$db->query(
            'SELECT COALESCE(MAX(uai_sort), 0) FROM ' . Cot::$db->usersavatarment . ' WHERE uai_userid = ? AND uai_type = ?',
            [$uid, $typeCode]
        )->fetchColumn();

        $data = [
            'uai_userid' => $uid,
            'uai_type' => $typeCode,
            'uai_file' => $relMain,
            'uai_thumb' => $relThumb,
            'uai_width' => imagesx($main),
            'uai_height' => imagesy($main),
            'uai_size' => strlen($bin),
            'uai_origsize' => $size,
            'uai_origfmt' => $fmt,
            'uai_hash' => $hash,
            'uai_alt' => '',
            'uai_active' => ($single || !$existing) ? 1 : 0,
            'uai_sort' => $sortMax + 10,
            'uai_ip' => mb_substr((string) (Cot::$usr['ip'] ?? ''), 0, 45),
            'uai_created' => $now,
            'uai_updated' => $now,
        ];
        Cot::$db->insert(Cot::$db->usersavatarment, $data);
        $data['uai_id'] = (int) Cot::$db->lastInsertId();
        $written = [];

        if ($single) {
            foreach ($existing as $old) {
                cot_usersavatarment_unlink((string) $old['uai_file']);
                cot_usersavatarment_unlink((string) $old['uai_thumb']);
                Cot::$db->delete(Cot::$db->usersavatarment, 'uai_id = ?', [(int) $old['uai_id']]);
            }
        }
        cot_usersavatarment_cache($uid, null, true);

        $row = $data;
        /* === Hook === */
        foreach (cot_getextplugins('usersavatarment.upload.done') as $pl) {
            include $pl;
        }
        /* ===== */

        return ['ok' => true, 'row' => $data];
    } catch (Throwable $e) {
        error_log('usersavatarment ingest: ' . $e->getMessage());
        return $fail('save_failed');
    } finally {
        foreach ($written as $rel) {
            cot_usersavatarment_unlink($rel);
        }
        if ($locked) {
            Cot::$db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }
}

/**
 * Handles an uploaded $_FILES entry.
 *
 * @param array<string, mixed> $file
 * @param array<string, mixed> $crop
 * @return array{ok:bool,error?:string,args?:array,row?:array,duplicate?:bool}
 */
function cot_usersavatarment_handle_upload(int $uid, string $typeCode, array $file, array $crop = []): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        $map = [
            UPLOAD_ERR_INI_SIZE => 'too_large_php', UPLOAD_ERR_FORM_SIZE => 'too_large_php',
            UPLOAD_ERR_PARTIAL => 'partial', UPLOAD_ERR_NO_FILE => 'no_file',
        ];
        return ['ok' => false, 'error' => $map[$err] ?? 'save_failed'];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'no_file'];
    }

    return cot_usersavatarment_ingest($uid, $typeCode, $tmp, (string) ($file['name'] ?? ''), ['crop' => $crop]);
}

/* ============================================================================
 * AJAX
 * ========================================================================== */

/**
 * Sends a JSON response and stops the script.
 *
 * @param array<string, mixed> $data
 */
function cot_usersavatarment_json(array $data, int $status = 200): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * Sends an error response with a localised message.
 *
 * @param array<int|string, mixed> $args
 */
function cot_usersavatarment_json_error(string $code, int $status = 400, array $args = []): never
{
    cot_usersavatarment_json(['ok' => false, 'error' => $code, 'message' => cot_usersavatarment_msg($code, $args)], $status);
}

/**
 * CSRF check for AJAX POST requests (the token is the Cotonti "x" token: $sys['xk'], the previous one is accepted too).
 */
function cot_usersavatarment_token_ok(): bool
{
    $x = $_POST['x'] ?? '';
    if (!is_string($x) || $x === '') {
        return false;
    }
    $cur = (string) (Cot::$sys['xk'] ?? '');
    $prev = (string) (Cot::$sys['xk_prev'] ?? '');
    return ($cur !== '' && hash_equals($cur, $x)) || ($prev !== '' && hash_equals($prev, $x));
}

/**
 * All images of a user for JSON: type => [items].
 *
 * @return array<string, array<int, array<string, mixed>>>
 */
function cot_usersavatarment_items_json(int $uid): array
{
    $out = [];
    foreach (cot_usersavatarment_types() as $code => $type) {
        $out[$code] = [];
    }
    foreach (cot_usersavatarment_user_rows($uid) as $row) {
        if (isset($out[$row['uai_type']])) {
            $out[$row['uai_type']][] = cot_usersavatarment_public($row);
        }
    }
    return $out;
}

/**
 * AJAX dispatcher, called from the "ajax" hook: index.php?r=usersavatarment&a=<action>
 * Actions: list (GET); upload, delete, primary, sort, caption (POST + CSRF token).
 */
function cot_usersavatarment_ajax(): never
{
    $act = (string) cot_import('a', 'G', 'ALP');
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $actor = (int) (Cot::$usr['id'] ?? 0);

    if ($actor < 1) {
        cot_usersavatarment_json_error('auth', 401);
    }
    if (!cot_auth('plug', 'usersavatarment', 'W')) {
        cot_usersavatarment_json_error('forbidden', 403);
    }

    if ($method === 'POST' && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // post_max_size exceeded: PHP discarded the whole request
        cot_usersavatarment_json_error('too_large_php', 413);
    }

    $uid = $method === 'POST' ? (int) cot_import('uid', 'P', 'INT') : (int) cot_import('uid', 'G', 'INT');
    if ($uid < 1) {
        $uid = $actor;
    }

    if ($act === 'list') {
        if ($method !== 'GET' || !cot_usersavatarment_can_manage($uid)) {
            cot_usersavatarment_json_error('forbidden', 403);
        }
        cot_usersavatarment_json(['ok' => true, 'items' => cot_usersavatarment_items_json($uid)]);
    }

    if ($method !== 'POST') {
        cot_usersavatarment_json_error('method', 405);
    }
    if (!cot_usersavatarment_token_ok()) {
        cot_usersavatarment_json_error('token', 403);
    }

    switch ($act) {
        case 'upload':
            if (!cot_usersavatarment_can_manage($uid)) {
                cot_usersavatarment_json_error('forbidden', 403);
            }
            $type = strtolower((string) cot_import('type', 'P', 'ALP'));
            $crop = [
                'x' => (int) cot_import('cx', 'P', 'INT'),
                'y' => (int) cot_import('cy', 'P', 'INT'),
                'w' => (int) cot_import('cw', 'P', 'INT'),
                'h' => (int) cot_import('ch', 'P', 'INT'),
            ];
            $res = cot_usersavatarment_handle_upload($uid, $type, (array) ($_FILES['file'] ?? []), $crop);
            if (!$res['ok']) {
                $status = in_array($res['error'], ['rate'], true) ? 429 : (in_array($res['error'], ['too_large_php', 'too_large_cfg'], true) ? 413 : 400);
                cot_usersavatarment_json_error($res['error'], $status, $res['args'] ?? []);
            }
            cot_usersavatarment_json([
                'ok' => true,
                'duplicate' => !empty($res['duplicate']),
                'item' => cot_usersavatarment_public($res['row']),
                'items' => cot_usersavatarment_items_json($uid),
            ]);

        case 'delete':
        case 'primary':
        case 'caption':
            $id = (int) cot_import('id', 'P', 'INT');
            if ($id < 1) {
                cot_usersavatarment_json_error('not_found', 404);
            }
            $owner = (int) Cot::$db->query('SELECT uai_userid FROM ' . Cot::$db->usersavatarment . ' WHERE uai_id = ?', [$id])->fetchColumn();
            if ($owner < 1) {
                cot_usersavatarment_json_error('not_found', 404);
            }
            $e = match ($act) {
                'delete' => cot_usersavatarment_delete($id),
                'primary' => cot_usersavatarment_set_primary($id),
                default => cot_usersavatarment_set_caption($id, (string) cot_import('alt', 'P', 'TXT')),
            };
            if ($e !== '') {
                cot_usersavatarment_json_error($e, $e === 'forbidden' ? 403 : 404);
            }
            cot_usersavatarment_json(['ok' => true, 'items' => cot_usersavatarment_items_json($owner)]);

        case 'sort':
            $type = strtolower((string) cot_import('type', 'P', 'ALP'));
            $ids = array_filter(explode(',', (string) cot_import('ids', 'P', 'TXT')), 'strlen');
            $e = cot_usersavatarment_reorder($uid, $type, $ids);
            if ($e !== '') {
                cot_usersavatarment_json_error($e, $e === 'forbidden' ? 403 : 400);
            }
            cot_usersavatarment_json(['ok' => true, 'items' => cot_usersavatarment_items_json($uid)]);
    }

    cot_usersavatarment_json_error('method', 404);
}

/* ============================================================================
 * Rendering
 * ========================================================================== */

/**
 * Links a CSS/JS file (path relative to the site root) to the page, once.
 */
function cot_usersavatarment_link(string $rel, bool $isCss, bool $versioned = true): void
{
    static $done = [];
    if (isset($done[$rel])) {
        return;
    }
    $done[$rel] = true;

    try {
        if (class_exists('Resources')) {
            $isCss ? Resources::linkFile($rel) : Resources::linkFileFooter($rel);
            return;
        }
    } catch (Throwable $e) {
        // fall through to the manual tag
    }
    $url = COT_SITE_URI . $rel . ($versioned ? '?v=2.1.0' : '');
    $tag = $isCss
        ? '<link rel="stylesheet" href="' . $url . '">'
        : '<script src="' . $url . '" defer></script>';
    Cot::$out['head'] = (Cot::$out['head'] ?? '') . $tag;
}

/**
 * Adds the plugin CSS (and JS for the upload widget) to the page.
 */
function cot_usersavatarment_assets(bool $withJs = false): void
{
    $base = (Cot::$cfg['plugins_dir'] ?? 'plugins') . '/usersavatarment/';
    cot_usersavatarment_link($base . 'css/usersavatarment.css', true);
    if ($withJs) {
        cot_usersavatarment_link($base . 'js/usersavatarment.js', false);
    }
}

/**
 * Adds the gallery assets: the plugin CSS and the gallery script (carousel + Fancybox binding).
 * Fancybox itself (lib/fancybox/css/fancybox.css, lib/fancybox/js/fancybox.umd.js) is NOT linked here:
 * the theme must load it (see docs/INTEGRATION.ru.md).
 */
function cot_usersavatarment_gallery_assets(): void
{
    cot_usersavatarment_assets(false);
    $base = (Cot::$cfg['plugins_dir'] ?? 'plugins') . '/usersavatarment/';
    cot_usersavatarment_link($base . 'js/usersavatarment.gallery.js', false);
}

/**
 * Initials for the placeholder avatar.
 */
function cot_usersavatarment_initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '?';
    }
    $parts = preg_split('/[\s._\-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [$name];
    $first = mb_substr($parts[0], 0, 1);
    $second = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : mb_substr($parts[0], 1, 1);
    return mb_strtoupper($first . $second);
}

/**
 * Builds the HTML of an image (or the placeholder for a missing one).
 *
 * @param array<string, mixed>|null $row DB row or null
 * @param array<string, mixed> $type
 */
function cot_usersavatarment_img(?array $row, array $type, string $userName = '', bool $thumb = false): string
{
    $code = (string) $type['uat_code'];
    $shape = (string) $type['uat_shape'];

    if ($row) {
        $rel = $thumb && $row['uai_thumb'] !== '' ? $row['uai_thumb'] : $row['uai_file'];
        $alt = $row['uai_alt'] !== '' ? $row['uai_alt'] : ($userName !== '' ? $userName : cot_usersavatarment_type_title($type));
        return cot_rc('usersavatarment_img', [
            'src' => htmlspecialchars(cot_usersavatarment_url((string) $rel), ENT_QUOTES),
            'alt' => htmlspecialchars((string) $alt, ENT_QUOTES),
            'code' => htmlspecialchars($code, ENT_QUOTES),
            'shape' => htmlspecialchars($shape, ENT_QUOTES),
            'dim' => $thumb && $row['uai_thumb'] !== ''
                ? ''
                : ' width="' . (int) $row['uai_width'] . '" height="' . (int) $row['uai_height'] . '"',
        ]);
    }

    if ($code === 'avatar' || (int) $type['uat_max_items'] <= 1 && $shape === 'circle') {
        $hue = crc32($userName !== '' ? $userName : 'anonymous') % 360;
        return cot_rc('usersavatarment_initials', [
            'code' => htmlspecialchars($code, ENT_QUOTES),
            'shape' => htmlspecialchars($shape, ENT_QUOTES),
            'hue' => $hue,
            'initials' => htmlspecialchars(cot_usersavatarment_initials($userName), ENT_QUOTES),
            'alt' => htmlspecialchars($userName !== '' ? $userName : cot_usersavatarment_type_title($type), ENT_QUOTES),
        ]);
    }

    return '';
}

/**
 * Avatar (image or initials) of any user by id - for places that have no usertags set,
 * e.g. the site header: {PHP.usr.id|cot_usersavatarment_avatar($this)}
 */
function cot_usersavatarment_avatar(int $uid, string $userName = '', bool $thumb = true): string
{
    $types = cot_usersavatarment_types();
    if (!isset($types['avatar'])) {
        return '';
    }
    if ($userName === '' && $uid > 0 && $uid === (int) (Cot::$usr['id'] ?? 0)) {
        $userName = (string) Cot::$usr['name'];
    }
    $active = $uid > 0 ? cot_usersavatarment_active($uid) : [];

    return cot_usersavatarment_img($active['avatar'] ?? null, $types['avatar'], $userName, $thumb);
}

/**
 * URL of the primary image of a type for any user ('' if none): {PHP.usr.id|cot_usersavatarment_src($this, 'cover')}
 */
function cot_usersavatarment_src(int $uid, string $type = 'avatar', bool $thumb = false): string
{
    $row = $uid > 0 ? (cot_usersavatarment_active($uid)[$type] ?? null) : null;
    if (!$row) {
        return '';
    }
    return cot_usersavatarment_url((string) ($thumb && $row['uai_thumb'] !== '' ? $row['uai_thumb'] : $row['uai_file']));
}

/**
 * Cover + avatar header block for the profile page.
 *
 * @param array<string, array<string, mixed>> $active
 * @param array<string, array<string, mixed>> $types
 */
function cot_usersavatarment_header(array $active, array $types, string $userName): string
{
    if (!isset($types['cover']) && !isset($types['avatar'])) {
        return '';
    }
    $cover = isset($types['cover']) ? cot_usersavatarment_img($active['cover'] ?? null, $types['cover'], $userName) : '';
    $avatar = isset($types['avatar']) ? cot_usersavatarment_img($active['avatar'] ?? null, $types['avatar'], $userName) : '';

    return cot_rc('usersavatarment_header', [
        'cover' => $cover,
        'avatar' => $avatar,
        'class' => $cover === '' ? ' uam-header-nocover' : '',
    ]);
}

/**
 * Gallery HTML of a multi-image type. Two templates (theme-overridable tpl files):
 *  - tiles    : usersavatarment.gallery.tiles.tpl    - grid of thumbnails
 *  - carousel : usersavatarment.gallery.carousel.tpl - one big image and a thumbnail strip below
 * Both open the images in the Fancybox lightbox (swipe / arrows) when the theme loads Fancybox.
 *
 * @param string|null $mode 'tiles' | 'carousel' | null = plugin setting "gallery_template"
 */
function cot_usersavatarment_gallery(int $uid, string $typeCode, string $userName = '', ?string $mode = null): string
{
    $types = cot_usersavatarment_types();
    if (!isset($types[$typeCode])) {
        return '';
    }
    $rows = cot_usersavatarment_rows_of($uid, $typeCode);
    if (!$rows) {
        return '';
    }
    if (!in_array($mode, ['tiles', 'carousel'], true)) {
        $mode = (string) cot_usersavatarment_cfg('gallery_template', 'tiles');
        $mode = $mode === 'carousel' ? 'carousel' : 'tiles';
    }
    cot_usersavatarment_gallery_assets();

    $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES);
    $id = 'uam-' . $uid . '-' . $typeCode . '-' . $mode;

    $tt = new XTemplate(cot_tplfile('usersavatarment.gallery.' . $mode, 'plug'));
    $tt->assign([
        'GAL_ID' => $esc($id),
        'GAL_CODE' => $esc($typeCode),
        'GAL_COUNT' => count($rows),
        'GAL_BIND' => (int) cot_usersavatarment_cfg('fancybox', 1) === 1 ? 1 : 0,
        'GAL_PREV' => $esc((string) (Cot::$L['usersavatarment_gallery_prev'] ?? 'Previous')),
        'GAL_NEXT' => $esc((string) (Cot::$L['usersavatarment_gallery_next'] ?? 'Next')),
    ]);
    foreach (array_values($rows) as $i => $row) {
        $thumbRel = (string) ($row['uai_thumb'] !== '' ? $row['uai_thumb'] : $row['uai_file']);
        $caption = (string) $row['uai_alt'];
        $tt->assign([
            'ITEM_INDEX' => $i,
            'ITEM_NUM' => $i + 1,
            'ITEM_ACTIVE' => $i === 0 ? ' is-active' : '',
            'ITEM_SRC' => $esc(cot_usersavatarment_url((string) $row['uai_file'])),
            'ITEM_THUMB' => $esc(cot_usersavatarment_url($thumbRel)),
            'ITEM_W' => (int) $row['uai_width'],
            'ITEM_H' => (int) $row['uai_height'],
            'ITEM_CAPTION' => $esc($caption),
            'ITEM_ALT' => $esc($caption !== '' ? $caption : $userName),
            'ITEM_IMG' => cot_usersavatarment_img($row, $types[$typeCode], $userName, true),
        ]);
        if ($mode === 'carousel') {
            $tt->parse('MAIN.SLIDE');
            $tt->parse('MAIN.THUMB');
        } else {
            $tt->parse('MAIN.ITEM');
        }
    }
    $tt->parse('MAIN');

    return $tt->text('MAIN');
}

/**
 * Builds the upload widget for the profile / user edit page.
 */
function cot_usersavatarment_widget(int $uid, string $userName = ''): string
{
    if ($uid < 1 || !cot_usersavatarment_can_manage($uid)) {
        return '';
    }
    $types = cot_usersavatarment_types();
    if (!$types) {
        return '';
    }
    cot_usersavatarment_assets(true);

    $i18n = [];
    foreach (Cot::$L as $key => $value) {
        if (is_string($value) && str_starts_with((string) $key, 'usersavatarment_js_')) {
            $i18n[substr((string) $key, strlen('usersavatarment_js_'))] = $value;
        }
    }

    $items = cot_usersavatarment_items_json($uid);
    $cfgTypes = [];
    foreach ($types as $code => $type) {
        $cfgTypes[] = [
            'code' => $code,
            'title' => cot_usersavatarment_type_title($type),
            'width' => (int) $type['uat_width'],
            'height' => (int) $type['uat_height'],
            'ratio' => (string) $type['uat_ratio'],
            'max' => (int) $type['uat_max_items'],
            'shape' => (string) $type['uat_shape'],
            'minpx' => (int) $type['uat_minpx'],
            'items' => $items[$code] ?? [],
        ];
    }

    $exts = array_keys(cot_usersavatarment_formats()['whitelist']);
    $config = [
        'endpoint' => cot_url('index', ['r' => 'usersavatarment'], '', true),
        'token' => (string) Cot::$sys['xk'],
        'uid' => $uid,
        'maxBytes' => cot_usersavatarment_max_bytes(),
        'quality' => max(0.5, min(0.95, (int) cot_usersavatarment_cfg('webp_quality', 82) / 100)),
        'accept' => 'image/*,.' . implode(',.', $exts),
        'types' => $cfgTypes,
        'i18n' => $i18n,
    ];

    $tt = new XTemplate(cot_tplfile('usersavatarment.widget', 'plug'));
    $tt->assign([
        'UAM_CONFIG' => htmlspecialchars(
            (string) json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE),
            ENT_QUOTES
        ),
        'UAM_MAX_MB' => (int) round(cot_usersavatarment_max_bytes() / 1048576),
        'UAM_ACCEPT' => htmlspecialchars($config['accept'], ENT_QUOTES),
        'UAM_USERNAME' => htmlspecialchars($userName, ENT_QUOTES),
    ]);
    foreach ($types as $code => $type) {
        $tt->assign([
            'TYPE_CODE' => htmlspecialchars($code, ENT_QUOTES),
            'TYPE_TITLE' => htmlspecialchars(cot_usersavatarment_type_title($type), ENT_QUOTES),
            'TYPE_WIDTH' => (int) $type['uat_width'],
            'TYPE_HEIGHT' => (int) $type['uat_height'],
            'TYPE_RATIO' => htmlspecialchars((string) $type['uat_ratio'], ENT_QUOTES),
            'TYPE_MAX' => (int) $type['uat_max_items'],
            'TYPE_SINGLE' => (int) $type['uat_max_items'] <= 1 ? 1 : 0,
            'TYPE_SHAPE' => htmlspecialchars((string) $type['uat_shape'], ENT_QUOTES),
        ]);
        $tt->parse('MAIN.TYPE');
    }
    $tt->parse('MAIN');

    return $tt->text('MAIN');
}

/* ============================================================================
 * Maintenance (admin)
 * ========================================================================== */

/**
 * Removes images whose owner no longer exists.
 *
 * @return int number of removed images
 */
function cot_usersavatarment_cleanup_orphans(int $limit = 500): int
{
    $rows = Cot::$db->query(
        'SELECT a.uai_id FROM ' . Cot::$db->usersavatarment . ' a LEFT JOIN ' . Cot::$db->users
        . ' u ON u.user_id = a.uai_userid WHERE u.user_id IS NULL LIMIT ' . max(1, $limit)
    )->fetchAll(PDO::FETCH_COLUMN);
    $n = 0;
    foreach ($rows as $id) {
        if (cot_usersavatarment_delete((int) $id, true) === '') {
            $n++;
        }
    }
    return $n;
}

/**
 * Moves files that were saved in the old layout (<type>/<bucket>/<file>) into the per-user folders
 * (<type>/<bucket>/<uid>/<file>) and updates the DB. A row is changed only after its files were moved;
 * on any problem the files are moved back. Works in batches (cursor = last processed image id).
 *
 * @return array{moved:int,skipped:int,last:int,finished:bool}
 */
function cot_usersavatarment_reorganize(int $after = 0, int $batch = 100): array
{
    $res = ['moved' => 0, 'skipped' => 0, 'last' => $after, 'finished' => true];
    $rows = Cot::$db->query(
        'SELECT * FROM ' . Cot::$db->usersavatarment . ' WHERE uai_id > ? ORDER BY uai_id ASC LIMIT ' . max(1, $batch),
        [$after]
    )->fetchAll();
    $root = cot_usersavatarment_root();

    foreach ($rows as $row) {
        $uid = (int) $row['uai_userid'];
        $res['last'] = (int) $row['uai_id'];
        $want = cot_usersavatarment_user_dir($uid, (string) $row['uai_type']);

        $plan = [];
        $ok = true;
        foreach (['uai_file', 'uai_thumb'] as $col) {
            $old = (string) $row[$col];
            if ($old === '' || str_starts_with($old, $want)) {
                continue;
            }
            $target = $want . basename($old);
            if (!cot_usersavatarment_safe_rel($old) || !is_file($root . $old) || !cot_usersavatarment_safe_rel($target) || file_exists($root . $target)) {
                $ok = false;
                break;
            }
            $plan[$col] = [$old, $target];
        }
        if (!$ok) {
            $res['skipped']++;
            continue;
        }
        if (!$plan) {
            continue;
        }

        $done = [];
        $failed = false;
        foreach ($plan as $col => [$old, $target]) {
            $dir = dirname($root . $target);
            if ((!is_dir($dir) && !@mkdir($dir, (int) (Cot::$cfg['dir_perms'] ?? 0755), true) && !is_dir($dir)) || !@rename($root . $old, $root . $target)) {
                $failed = true;
                break;
            }
            $done[$col] = [$old, $target];
        }
        if ($failed) {
            foreach ($done as [$old, $target]) {
                @rename($root . $target, $root . $old);
            }
            $res['skipped']++;
            continue;
        }

        $data = [];
        foreach ($done as $col => [, $target]) {
            $data[$col] = $target;
        }
        try {
            Cot::$db->update(Cot::$db->usersavatarment, $data, 'uai_id = ?', [(int) $row['uai_id']]);
        } catch (Throwable $e) {
            foreach ($done as [$old, $target]) {
                @rename($root . $target, $root . $old);
            }
            $res['skipped']++;
            continue;
        }
        foreach ($done as [$old]) {
            $dir = dirname($old);
            for ($i = 0; $i < 2 && preg_match('/^\d+$/', basename($dir)); $i++) {
                if (!@rmdir($root . $dir)) {
                    break;
                }
                $dir = dirname($dir);
            }
        }
        cot_usersavatarment_cache($uid, null, true);
        $res['moved']++;
    }
    $res['finished'] = count($rows) < $batch;

    return $res;
}

/**
 * Imports images of the legacy "userimages" plugin (columns user_avatar / user_photo of the users table)
 * through the normal pipeline (converted to WebP). Legacy files and columns are left untouched.
 *
 * @return array{done:int,skipped:int,last:int,finished:bool}
 */
function cot_usersavatarment_import_legacy(int $after = 0, int $batch = 25): array
{
    $result = ['done' => 0, 'skipped' => 0, 'last' => $after, 'finished' => true];
    $map = ['user_avatar' => 'avatar', 'user_photo' => 'photo'];
    $types = cot_usersavatarment_types();

    $cols = [];
    foreach ($map as $col => $type) {
        if (isset($types[$type]) && Cot::$db->query('SHOW COLUMNS FROM ' . Cot::$db->users . ' LIKE ' . Cot::$db->quote($col))->rowCount() > 0) {
            $cols[$col] = $type;
        }
    }
    if (!$cols) {
        return $result;
    }

    $select = implode(', ', array_map(static fn(string $c): string => 'u.`' . $c . '`', array_keys($cols)));
    $users = Cot::$db->query(
        "SELECT u.user_id, $select FROM " . Cot::$db->users . ' u WHERE u.user_id > ? ORDER BY u.user_id ASC LIMIT ' . max(1, $batch),
        [$after]
    )->fetchAll();
    $root = cot_usersavatarment_root();

    foreach ($users as $u) {
        $uid = (int) $u['user_id'];
        $result['last'] = $uid;
        foreach ($cols as $col => $typeCode) {
            $legacy = (string) $u[$col];
            if ($legacy === '') {
                continue;
            }
            $has = (int) Cot::$db->query(
                'SELECT COUNT(*) FROM ' . Cot::$db->usersavatarment . ' WHERE uai_userid = ? AND uai_type = ?',
                [$uid, $typeCode]
            )->fetchColumn();
            $real = realpath($root . ltrim($legacy, '/'));
            if ($has > 0 || $real === false || !is_file($real) || !str_starts_with($real, rtrim($root, '/'))) {
                $result['skipped']++;
                continue;
            }
            $r = cot_usersavatarment_ingest($uid, $typeCode, $real, basename($real), ['check_rate' => false]);
            $r['ok'] ? $result['done']++ : $result['skipped']++;
        }
    }
    $result['finished'] = count($users) < $batch;

    return $result;
}
