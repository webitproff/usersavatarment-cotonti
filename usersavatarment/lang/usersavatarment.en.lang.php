<?php
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.en.lang.php
 *
 * Path:     plugins/usersavatarment/lang/usersavatarment.en.lang.php
 * Purpose:  English language file (plugin info, settings, admin panel, widget, error messages, JS strings)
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

// ===== PLUGIN INFO =====
$L['info_name'] = 'Users Avatarment';
$L['info_desc'] = 'Avatars, profile covers and user photo galleries. In-browser cropping, WebP conversion, dedicated database tables';
$L['info_notes'] = 'Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+';

$L['usersavatarment_title'] = $L['info_name'];
$L['usersavatarment_desc']  = $L['info_desc'];
$L['usersavatarment_name']  = $L['info_name'];

// ===== HELP INFO =====

$L['usersavatarment_help'] = 'Image types, statistics, server capabilities, moderation and maintenance.';


// ===== SETTINGS =====
$L['cfg_max_upload_mb'] = 'Maximum file size (MB)';
$L['cfg_webp_quality'] = 'WebP quality (initial, 60-95)';
$L['cfg_max_output_kb'] = 'Target maximum size of the saved image (KB)';
$L['cfg_max_output_kb_hint'] = 'Quality is reduced automatically until the image fits';
$L['cfg_max_megapixels'] = 'Maximum source resolution (megapixels)';
$L['cfg_max_megapixels_hint'] = 'Protection against decompression bombs';
$L['cfg_thumb_size'] = 'Thumbnail size, long side (px), 0 = no thumbnails';
$L['cfg_uploads_per_hour'] = 'Maximum uploads per user per hour (0 = no limit)';
$L['cfg_upload_dir'] = 'Upload directory (relative to site root)';
$L['cfg_use_imagick'] = 'Use Imagick for HEIC/HEIF, AVIF, TIFF if GD cannot read them';
$L['cfg_load_css'] = 'Include plugin CSS on all pages';
$L['cfg_load_css_hint'] = 'Needed for initial-based avatars and image forms';
$L['cfg_gallery_template'] = 'Default gallery template (tiles / carousel)';
$L['cfg_fancybox'] = 'Bind Fancybox lightbox to gallery images';
$L['cfg_fancybox_hint'] = 'Fancybox must be included by the theme. Disable if the theme already binds [data-fancybox], otherwise a click will open two lightboxes';

// ===== ERRORS =====
$L['usersavatarment_err_unknown'] = 'Something went wrong. Try again.';
$L['usersavatarment_err_auth'] = 'Please log in to your account.';
$L['usersavatarment_err_forbidden'] = 'You do not have permission to perform this action.';
$L['usersavatarment_err_token'] = 'Security token has expired. Refresh the page and try again.';
$L['usersavatarment_err_method'] = 'Invalid request.';
$L['usersavatarment_err_too_large_php'] = 'The file is larger than the server allows (upload_max_filesize / post_max_size).';
$L['usersavatarment_err_too_large_cfg'] = 'The file is too large (maximum %d MB).';
$L['usersavatarment_err_partial'] = 'Upload was interrupted. Try again.';
$L['usersavatarment_err_no_file'] = 'No file received.';
$L['usersavatarment_err_bad_name'] = 'Invalid file name.';
$L['usersavatarment_err_blacklisted'] = 'This file type is forbidden.';
$L['usersavatarment_err_bad_format'] = 'Unsupported image format.';
$L['usersavatarment_err_corrupt'] = 'The image is corrupt or cannot be read.';
$L['usersavatarment_err_too_many_pixels'] = 'Image resolution is too large (maximum %d MP).';
$L['usersavatarment_err_too_small'] = 'The image is too small (minimum %d px on the long side).';
$L['usersavatarment_err_heic_unsupported'] = 'HEIC/HEIF is not supported by this server. On iPhone, choose Settings > Camera > Formats > Most Compatible or upload a JPG.';
$L['usersavatarment_err_no_webp'] = 'WebP support is not available on the server (GD).';
$L['usersavatarment_err_quota'] = 'Limit reached: maximum %d images of this type.';
$L['usersavatarment_err_rate'] = 'Too many uploads. Try again later.';
$L['usersavatarment_err_busy'] = 'The server is busy, try again in a few seconds.';
$L['usersavatarment_err_save_failed'] = 'Failed to save the image.';
$L['usersavatarment_err_bad_type'] = 'Unknown image type.';
$L['usersavatarment_err_not_found'] = 'Image not found.';
$L['usersavatarment_err_bad_order'] = 'Invalid order.';
$L['usersavatarment_err_type_code'] = 'The code must start with a letter and contain only a-z, 0-9 and _ (2-32 characters).';
$L['usersavatarment_err_type_ratio'] = 'Invalid aspect ratio.';
$L['usersavatarment_err_type_exists'] = 'A type with this code already exists.';
$L['usersavatarment_saved'] = 'Saved';
$L['usersavatarment_removed_n'] = 'Images removed: %d';
$L['usersavatarment_import_result'] = 'Imported: %d, skipped: %d';
$L['usersavatarment_stat_images'] = 'Images';
$L['usersavatarment_stat_images_short'] = 'pcs.';
$L['usersavatarment_stat_users'] = 'Users with images';
$L['usersavatarment_stat_disk'] = 'Disk space';
$L['usersavatarment_stat_saved'] = 'Savings vs originals';
$L['usersavatarment_caps'] = 'Server capabilities';
$L['usersavatarment_cap_fail'] = 'Problem';
$L['usersavatarment_cap_none'] = 'Unavailable';
$L['usersavatarment_max_upload'] = 'Maximum file size';
$L['usersavatarment_formats'] = 'Allowed formats';
$L['usersavatarment_whitelist'] = 'Whitelist (extensions)';
$L['usersavatarment_blacklist'] = 'Blacklist (always rejected)';
$L['usersavatarment_formats_hint'] = 'The lists are the $whitelist and $blacklist variables in inc/usersavatarment.image.php. Every image is converted to WebP and the original is deleted.';
$L['usersavatarment_types'] = 'Image types';
$L['usersavatarment_code'] = 'Code';
$L['usersavatarment_name'] = 'Name';
$L['usersavatarment_width'] = 'Max width';
$L['usersavatarment_height'] = 'Max height';
$L['usersavatarment_ratio'] = 'Aspect ratio';
$L['usersavatarment_max_items'] = 'Max count';
$L['usersavatarment_minpx'] = 'Min size';
$L['usersavatarment_shape'] = 'Shape';
$L['usersavatarment_sort'] = 'Sort order';
$L['usersavatarment_on'] = 'On';
$L['usersavatarment_confirm_type_remove'] = 'Delete this type along with ALL of its images?';
$L['usersavatarment_types_hint'] = 'Max count = 1: a new upload replaces the old one (avatar, cover). More than 1: gallery with a primary image. Tags: {USERS_..._CODE}, _SRC, _THUMB_SRC, _HAS, _COUNT.';
$L['usersavatarment_import'] = 'Import from "userimages"';
$L['usersavatarment_import_hint'] = 'Converts user_avatar / user_photo files from the old plugin to WebP and adds them here. Old files are not touched. Works in batches: click repeatedly until complete.';
$L['usersavatarment_import_run'] = 'Import next batch';
$L['usersavatarment_import_continue'] = 'continuation after user';
$L['usersavatarment_cleanup'] = 'Cleanup orphans';
$L['usersavatarment_cleanup_hint'] = 'Deletes images of non-existent users.';
$L['usersavatarment_cleanup_run'] = 'Clean';
$L['usersavatarment_recent'] = 'Recent uploads';
$L['usersavatarment_filter_uid'] = 'User ID';
$L['usersavatarment_original'] = 'original size and format';
$L['usersavatarment_confirm_delete'] = 'Delete this image?';
$L['usersavatarment_shape_circle'] = 'Circle';
$L['usersavatarment_shape_rounded'] = 'Rounded';
$L['usersavatarment_shape_rect'] = 'Rectangle';
$L['usersavatarment_ratio_free'] = 'Free';
$L['usersavatarment_type_avatar'] = 'Avatar';
$L['usersavatarment_type_cover'] = 'Profile cover';
$L['usersavatarment_type_photo'] = 'Photo';
$L['usersavatarment_change_cover'] = 'Change cover';
$L['usersavatarment_change_avatar'] = 'Change avatar';
$L['usersavatarment_drop_title'] = 'Drag an image here, paste from clipboard, or';
$L['usersavatarment_choose'] = 'Choose file';
$L['usersavatarment_camera'] = 'Take photo';
$L['usersavatarment_up_to'] = 'up to';
$L['usersavatarment_js_view'] = 'Open';
$L['usersavatarment_js_primary'] = 'Primary';
$L['usersavatarment_js_left'] = 'Left';
$L['usersavatarment_js_right'] = 'Right';
$L['usersavatarment_js_setprimary'] = 'Make primary';
$L['usersavatarment_js_caption'] = 'Edit caption';
$L['usersavatarment_js_captionph'] = 'Caption';
$L['usersavatarment_js_delete'] = 'Delete';
$L['usersavatarment_js_cancel'] = 'Cancel';
$L['usersavatarment_js_apply'] = 'Apply';
$L['usersavatarment_js_croptitle'] = 'Adjust image';
$L['usersavatarment_js_rotl'] = 'Rotate left';
$L['usersavatarment_js_rotr'] = 'Rotate right';
$L['usersavatarment_js_zoom'] = 'Zoom';
$L['usersavatarment_js_crophint'] = 'Drag, zoom with the mouse wheel or pinch';
$L['usersavatarment_js_toolarge'] = 'File is too large (maximum {max} MB)';
$L['usersavatarment_js_notimage'] = 'This is not an image';
$L['usersavatarment_js_optimizing'] = 'Optimizing...';
$L['usersavatarment_js_uploading'] = 'Uploading...';
$L['usersavatarment_js_server'] = 'Server converts';
$L['usersavatarment_js_saved'] = 'Saved';
$L['usersavatarment_js_dup'] = 'This image has already been uploaded';
$L['usersavatarment_js_confirm'] = 'Delete this image?';
$L['usersavatarment_js_quota'] = 'Limit reached: maximum {max} images';
$L['usersavatarment_js_counter'] = '{n} / {max}';
$L['usersavatarment_js_network'] = 'Network error. Check your connection.';
$L['usersavatarment_js_deleted'] = 'Deleted';
$L['usersavatarment_gallery_prev'] = 'Previous photo';
$L['usersavatarment_gallery_next'] = 'Next photo';

$L['usersavatarment_reorg'] = 'File reorganization';
$L['usersavatarment_reorg_hint'] = 'Moves files from the old structure (type/0/file) to user folders (type/0/ID/file) and updates the database. Works in batches: click repeatedly until complete (the page will show where to continue).';
$L['usersavatarment_reorg_run'] = 'Move next batch';
$L['usersavatarment_reorg_result'] = 'Moved: %d, skipped: %d';