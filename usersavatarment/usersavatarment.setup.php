<?php
/* ====================
[BEGIN_COT_EXT]
Code=usersavatarment
Name=Users Avatars, Covers and Photos
Category=files-media
Description=Avatars, profile covers and photo galleries for users: crop in browser, WebP conversion, own DB tables
Version=2.1.0
Date=2026-11-27
Author=webitproff
Copyright=Copyright (c) webitproff 2026
Notes=BSD License. Replaces the legacy "userimages" plugin: uninstall or disable userimages before enabling this plugin (both define the AVATAR / PHOTO user tags). Images are stored in own tables, the users table is not modified.
SQL=
Auth_guests=R
Lock_guests=W12345A
Auth_members=RW
Lock_members=12345
Recommends_modules=users
Requires_modules=users
[END_COT_EXT]

[BEGIN_COT_EXT_CONFIG]
max_upload_mb=01:select:4,6,8,10,12,16,20,25:12:Max upload size per file (MB)
webp_quality=02:select:60,65,70,75,80,82,85,90,95:82:WebP quality (start value, 60-95)
max_output_kb=03:string::600:Target maximum size of a stored image (KB); quality is lowered automatically to fit
max_megapixels=04:select:12,24,36,48,64,100:64:Max resolution of the source image (megapixels) - protection from decompression bombs
thumb_size=05:string::320:Thumbnail size, longest side (px). 0 = no thumbnails
uploads_per_hour=06:string::30:Max uploads per user per hour (0 = unlimited)
upload_dir=07:string::datas/usersavatarment:Upload directory (relative to the site root, letters, digits, _ - / only)
use_imagick=08:radio:0,1:1:Use Imagick (if installed) for formats GD cannot read (HEIC/HEIF, AVIF, TIFF)
load_css=09:radio:0,1:1:Load plugin CSS on every page (needed for initials avatars and shapes)
gallery_template=10:select:tiles,carousel:tiles:Default gallery template (tiles or carousel with thumbnails)
fancybox=11:radio:0,1:1:Bind the Fancybox lightbox to gallery images (Fancybox must be connected by the theme; turn off if the theme already binds [data-fancybox])
[END_COT_EXT_CONFIG]
==================== */

/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.setup.php
 *
 * Path:     plugins/usersavatarment/usersavatarment.setup.php
 * Purpose:  Extension metadata (registered in $db_core, $db_plugins, $db_auth) and plugin settings (registered in $db_config)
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
