<?php
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.image.php
 *
 * Path:     plugins/usersavatarment/inc/usersavatarment.image.php
 * Purpose:  Image pipeline, independent from the DB layer:
 *           format whitelist/blacklist, file name validation, magic-bytes sniffing, safe decoding (GD, Imagick fallback),
 *           EXIF orientation, crop + resize, WebP encoding with adaptive quality, atomic file writing.
 *           The original file is never kept: every image is re-encoded (this also strips EXIF/GPS and any polyglot payload).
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
 * The two format lists. Change them here (or via the usersavatarment.formats hook is not provided on purpose:
 * the lists decide what reaches the decoders, so they live in code, not in the database).
 *
 * WHITELIST - extension => allowed MIME types. Only these extensions are accepted.
 * BLACKLIST - extensions that are rejected outright. It is checked against EVERY dot-separated segment
 *             of the file name, so "shell.php.jpg" and ".htaccess" are refused even if the last segment looks fine.
 *
 * @return array{whitelist: array<string, string[]>, blacklist: string[]}
 */
function cot_usersavatarment_formats(): array
{
    $whitelist = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'jpe'  => ['image/jpeg'],
        'jfif' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'bmp'  => ['image/bmp', 'image/x-ms-bmp'],
        'avif' => ['image/avif'],
        'heic' => ['image/heic', 'image/heif'],
        'heif' => ['image/heif', 'image/heic'],
        'tif'  => ['image/tiff'],
        'tiff' => ['image/tiff'],
    ];

    $blacklist = [
        'svg', 'svgz', 'ico', 'cur',
        'php', 'php2', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phtml', 'pht', 'phps', 'phar', 'inc',
        'html', 'htm', 'xhtml', 'shtml', 'xml', 'xsl', 'js', 'mjs', 'css', 'swf',
        'htaccess', 'htpasswd', 'ini', 'user', 'config',
        'exe', 'dll', 'bat', 'cmd', 'com', 'msi', 'sh', 'bash', 'cgi', 'pl', 'py', 'rb', 'jsp', 'asp', 'aspx', 'cfm',
        'zip', 'rar', '7z', 'gz', 'tar', 'pdf', 'doc', 'docx',
    ];

    return ['whitelist' => $whitelist, 'blacklist' => $blacklist];
}

/**
 * Maps a file extension to the canonical format name used by the sniffer.
 */
function cot_usersavatarment_ext_format(string $ext): string
{
    return match ($ext) {
        'jpg', 'jpeg', 'jpe', 'jfif' => 'jpeg',
        'png' => 'png',
        'webp' => 'webp',
        'gif' => 'gif',
        'bmp' => 'bmp',
        'avif' => 'avif',
        'heic', 'heif' => 'heic',
        'tif', 'tiff' => 'tiff',
        default => '',
    };
}

/**
 * Set of canonical formats allowed by the whitelist.
 *
 * @return string[]
 */
function cot_usersavatarment_allowed_formats(): array
{
    $formats = [];
    foreach (array_keys(cot_usersavatarment_formats()['whitelist']) as $ext) {
        $formats[cot_usersavatarment_ext_format($ext)] = true;
    }
    unset($formats['']);
    return array_keys($formats);
}

/**
 * Validates the client-supplied file name. The name is NEVER used to build a path, it is checked only
 * to refuse obviously hostile uploads early.
 *
 * @return string '' if OK or an error code: bad_name | blacklisted | bad_format
 */
function cot_usersavatarment_validate_name(string $name): string
{
    $name = str_replace("\0", '', $name);
    $base = basename(str_replace('\\', '/', $name));
    if ($base === '' || strlen($base) > 255 || preg_match('/[\x00-\x1F\x7F]/', $base)) {
        return 'bad_name';
    }

    $lists = cot_usersavatarment_formats();
    $segments = explode('.', strtolower($base));
    $ext = count($segments) > 1 ? (string) end($segments) : '';

    foreach ($segments as $i => $segment) {
        if ($i > 0 && in_array($segment, $lists['blacklist'], true)) {
            return 'blacklisted';
        }
    }
    if ($ext !== '' && !isset($lists['whitelist'][$ext])) {
        return 'bad_format';
    }

    return '';
}

/**
 * Detects the real image format by magic bytes (the MIME type and extension sent by the client are not trusted).
 *
 * @return string jpeg|png|gif|webp|bmp|avif|heic|tiff or '' when unknown
 */
function cot_usersavatarment_sniff(string $path): string
{
    $fh = @fopen($path, 'rb');
    if (!$fh) {
        return '';
    }
    $h = (string) fread($fh, 64);
    fclose($fh);

    if (strncmp($h, "\xFF\xD8\xFF", 3) === 0) {
        return 'jpeg';
    }
    if (strncmp($h, "\x89PNG\r\n\x1A\n", 8) === 0) {
        return 'png';
    }
    if (strncmp($h, 'GIF87a', 6) === 0 || strncmp($h, 'GIF89a', 6) === 0) {
        return 'gif';
    }
    if (strncmp($h, 'RIFF', 4) === 0 && substr($h, 8, 4) === 'WEBP') {
        return 'webp';
    }
    if (strncmp($h, 'BM', 2) === 0) {
        return 'bmp';
    }
    if (substr($h, 4, 4) === 'ftyp') {
        $brands = substr($h, 8, 48);
        if (str_contains($brands, 'avif') || str_contains($brands, 'avis')) {
            return 'avif';
        }
        if (preg_match('/heic|heix|hevc|hevx|heim|heis|mif1|msf1/', $brands)) {
            return 'heic';
        }
    }
    if (strncmp($h, "II*\0", 4) === 0 || strncmp($h, "MM\0*", 4) === 0) {
        return 'tiff';
    }

    return '';
}

/**
 * WebP encoder is mandatory: every image is stored as WebP.
 */
function cot_usersavatarment_webp_supported(): bool
{
    if (!function_exists('imagewebp')) {
        return false;
    }
    $info = function_exists('gd_info') ? gd_info() : [];
    return !empty($info['WebP Support']);
}

/**
 * Is Imagick usable for the given canonical format?
 */
function cot_usersavatarment_imagick_ok(string $fmt): bool
{
    static $cache = [];
    if (isset($cache[$fmt])) {
        return $cache[$fmt];
    }
    $enabled = (int) (Cot::$cfg['plugin']['usersavatarment']['use_imagick'] ?? 1) === 1;
    $ok = false;
    if ($enabled && class_exists('Imagick')) {
        try {
            $names = ['heic' => ['HEIC', 'HEIF'], 'avif' => ['AVIF'], 'tiff' => ['TIFF', 'TIF']];
            $formats = array_map('strtoupper', Imagick::queryFormats());
            foreach ($names[$fmt] ?? [strtoupper($fmt)] as $name) {
                if (in_array($name, $formats, true)) {
                    $ok = true;
                    break;
                }
            }
        } catch (Throwable $e) {
            $ok = false;
        }
    }
    return $cache[$fmt] = $ok;
}

/**
 * Reads image dimensions without decoding the pixels.
 *
 * @return array{0:int,1:int}|null [width, height] or null when the file is not a valid image of that format
 */
function cot_usersavatarment_probe(string $path, string $fmt): ?array
{
    $types = [
        'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'gif' => IMAGETYPE_GIF, 'webp' => IMAGETYPE_WEBP,
        'bmp' => IMAGETYPE_BMP, 'tiff' => IMAGETYPE_TIFF_II,
    ];
    if (defined('IMAGETYPE_AVIF')) {
        $types['avif'] = IMAGETYPE_AVIF;
    }

    if ($fmt !== 'heic') {
        $info = @getimagesize($path);
        if (is_array($info) && $info[0] > 0 && $info[1] > 0) {
            $type = (int) $info[2];
            $expected = $types[$fmt] ?? null;
            $same = $expected === $type || ($fmt === 'tiff' && in_array($type, [IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM], true));
            return $same ? [(int) $info[0], (int) $info[1]] : null;
        }
    }

    if (cot_usersavatarment_imagick_ok($fmt)) {
        try {
            $im = new Imagick();
            $im->pingImage($path);
            $size = [(int) $im->getImageWidth(), (int) $im->getImageHeight()];
            $im->clear();
            return ($size[0] > 0 && $size[1] > 0) ? $size : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    return null;
}

/**
 * Parses a php.ini size value (128M, 1G, -1) to bytes. Returns -1 for "unlimited".
 */
function cot_usersavatarment_ini_bytes(string|false $value): int
{
    if ($value === false || $value === '' || $value === '-1') {
        return -1;
    }
    $value = trim($value);
    $num = (int) $value;
    return match (strtolower(substr($value, -1))) {
        'g' => $num * 1024 * 1024 * 1024,
        'm' => $num * 1024 * 1024,
        'k' => $num * 1024,
        default => $num,
    };
}

/**
 * Makes sure there is enough memory to decode an image of the given size (tries to raise the limit within a hard cap).
 */
function cot_usersavatarment_ensure_memory(int $w, int $h): bool
{
    $need = (int) ($w * $h * 6) + 32 * 1024 * 1024;
    $hardCap = 1024 * 1024 * 1024;
    if ($need > $hardCap) {
        return false;
    }
    $limit = cot_usersavatarment_ini_bytes(ini_get('memory_limit'));
    if ($limit < 0) {
        return true;
    }
    $free = $limit - memory_get_usage(true);
    if ($need <= $free) {
        return true;
    }
    @ini_set('memory_limit', (string) ($limit + ($need - $free) + 8 * 1024 * 1024));
    $limit = cot_usersavatarment_ini_bytes(ini_get('memory_limit'));
    return $limit < 0 || ($limit - memory_get_usage(true)) >= $need;
}

/**
 * Applies the EXIF orientation of a JPEG to a GD image.
 */
function cot_usersavatarment_exif_orient(GdImage $img, string $path): GdImage
{
    if (!function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($path);
    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

    switch ($orientation) {
        case 2:
            imageflip($img, IMG_FLIP_HORIZONTAL);
            break;
        case 3:
            $img = imagerotate($img, 180, 0) ?: $img;
            break;
        case 4:
            imageflip($img, IMG_FLIP_VERTICAL);
            break;
        case 5:
            imageflip($img, IMG_FLIP_HORIZONTAL);
            $img = imagerotate($img, 90, 0) ?: $img;
            break;
        case 6:
            $img = imagerotate($img, -90, 0) ?: $img;
            break;
        case 7:
            imageflip($img, IMG_FLIP_HORIZONTAL);
            $img = imagerotate($img, -90, 0) ?: $img;
            break;
        case 8:
            $img = imagerotate($img, 90, 0) ?: $img;
            break;
    }

    return $img;
}

/**
 * Decodes an image into a truecolor GD image (EXIF orientation applied, first frame only for animations).
 *
 * @return GdImage|null null if the file cannot be decoded
 */
function cot_usersavatarment_load(string $path, string $fmt): ?GdImage
{
    $decoders = [
        'jpeg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'gif' => 'imagecreatefromgif',
        'webp' => 'imagecreatefromwebp', 'bmp' => 'imagecreatefrombmp', 'avif' => 'imagecreatefromavif',
    ];

    $img = null;
    $fn = $decoders[$fmt] ?? '';
    if ($fn !== '' && function_exists($fn)) {
        $loaded = @$fn($path);
        if ($loaded instanceof GdImage) {
            $img = $loaded;
            if ($fmt === 'jpeg') {
                $img = cot_usersavatarment_exif_orient($img, $path);
            }
        }
    }

    if ($img === null && cot_usersavatarment_imagick_ok($fmt)) {
        try {
            $im = new Imagick();
            $im->readImage($path . '[0]');
            if (method_exists($im, 'autoOrient')) {
                $im->autoOrient();
            }
            if (max($im->getImageWidth(), $im->getImageHeight()) > 4096) {
                $im->thumbnailImage(4096, 4096, true);
            }
            $im->stripImage();
            $im->setImageFormat('png');
            $blob = $im->getImageBlob();
            $im->clear();
            $loaded = @imagecreatefromstring($blob);
            if ($loaded instanceof GdImage) {
                $img = $loaded;
            }
        } catch (Throwable $e) {
            $img = null;
        }
    }

    if ($img === null) {
        return null;
    }
    if (!imageistruecolor($img)) {
        imagepalettetotruecolor($img);
    }

    return $img;
}

/**
 * Parses a ratio like "16:9" to a float (width / height). 'free', 'fit' and invalid values give null.
 */
function cot_usersavatarment_ratio(string $ratio): ?float
{
    if (preg_match('/^(\d{1,3}):(\d{1,3})$/', $ratio, $m) && (int) $m[1] > 0 && (int) $m[2] > 0) {
        return (int) $m[1] / (int) $m[2];
    }
    return null;
}

/**
 * Creates a transparent truecolor canvas.
 */
function cot_usersavatarment_canvas(int $w, int $h): GdImage
{
    $canvas = imagecreatetruecolor(max(1, $w), max(1, $h));
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
    return $canvas;
}

/**
 * Crops (client rectangle, then forced aspect ratio) and downsizes. Never upscales.
 *
 * @param array{x?:int,y?:int,w?:int,h?:int} $crop Optional crop rectangle in pixels of the oriented source image
 * @param array{uat_width:int,uat_height:int,uat_ratio:string} $type
 */
function cot_usersavatarment_fit(GdImage $src, array $type, array $crop = []): GdImage
{
    $sw = imagesx($src);
    $sh = imagesy($src);
    $cx = 0;
    $cy = 0;
    $cw = $sw;
    $ch = $sh;

    if (!empty($crop['w']) && !empty($crop['h'])) {
        $x = max(0, (int) ($crop['x'] ?? 0));
        $y = max(0, (int) ($crop['y'] ?? 0));
        $w = (int) $crop['w'];
        $h = (int) $crop['h'];
        if ($w >= 8 && $h >= 8 && $x + $w <= $sw && $y + $h <= $sh) {
            [$cx, $cy, $cw, $ch] = [$x, $y, $w, $h];
        }
    }

    $ratio = cot_usersavatarment_ratio((string) $type['uat_ratio']);
    $boxW = max(1, (int) $type['uat_width']);
    $boxH = max(1, (int) $type['uat_height']);

    if ($ratio !== null) {
        if ($cw / $ch > $ratio) {
            $newW = (int) round($ch * $ratio);
            $cx += (int) floor(($cw - $newW) / 2);
            $cw = max(1, $newW);
        } else {
            $newH = (int) round($cw / $ratio);
            $cy += (int) floor(($ch - $newH) / 2);
            $ch = max(1, $newH);
        }
        $tw = (int) min($cw, $boxW, floor($boxH * $ratio));
        $th = (int) max(1, round($tw / $ratio));
    } else {
        $scale = min(1.0, $boxW / $cw, $boxH / $ch);
        $tw = (int) max(1, round($cw * $scale));
        $th = (int) max(1, round($ch * $scale));
    }
    $tw = max(1, $tw);

    $dst = cot_usersavatarment_canvas($tw, $th);
    imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $tw, $th, $cw, $ch);

    return $dst;
}

/**
 * Scales an image so its longest side is $max px (no upscaling). Used for thumbnails.
 */
function cot_usersavatarment_thumb(GdImage $src, int $max): ?GdImage
{
    $w = imagesx($src);
    $h = imagesy($src);
    if ($max < 16 || max($w, $h) <= (int) ($max * 1.2)) {
        return null;
    }
    $scale = $max / max($w, $h);
    $tw = max(1, (int) round($w * $scale));
    $th = max(1, (int) round($h * $scale));
    $dst = cot_usersavatarment_canvas($tw, $th);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);

    return $dst;
}

/**
 * Encodes to WebP; lowers the quality step by step until the result fits $maxBytes (but never below 55).
 */
function cot_usersavatarment_encode(GdImage $img, int $quality, int $maxBytes): string
{
    $quality = max(55, min(95, $quality));
    do {
        ob_start();
        $ok = imagewebp($img, null, $quality);
        $bin = (string) ob_get_clean();
        if (!$ok || $bin === '') {
            return '';
        }
        if (strlen($bin) <= $maxBytes || $quality <= 55) {
            break;
        }
        $quality -= 7;
    } while (true);

    return $bin;
}

/**
 * Writes a file atomically (temporary file + rename) with the system permissions.
 */
function cot_usersavatarment_write(string $absPath, string $data): bool
{
    $dir = dirname($absPath);
    if (!is_dir($dir) && !@mkdir($dir, (int) (Cot::$cfg['dir_perms'] ?? 0755), true) && !is_dir($dir)) {
        return false;
    }
    $tmp = $absPath . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $data, LOCK_EX) !== strlen($data)) {
        @unlink($tmp);
        return false;
    }
    if (!@rename($tmp, $absPath)) {
        @unlink($tmp);
        return false;
    }
    @chmod($absPath, (int) (Cot::$cfg['file_perms'] ?? 0644));

    return true;
}
