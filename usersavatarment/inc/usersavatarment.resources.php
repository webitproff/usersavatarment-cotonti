<?php
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.resources.php
 *
 * Path:     plugins/usersavatarment/inc/usersavatarment.resources.php
 * Purpose:  HTML resource strings ($R) used by cot_rc(). A theme can override any of them in its own *.rc.php.
 *           All values passed to these strings are already HTML-escaped by the plugin.
 *           Uses Cot::$R (not the local $R) so it works when included from inside a function.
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

// <img> of a stored image
Cot::$R['usersavatarment_img'] = '<img src="{$src}" alt="{$alt}" class="uam-img uam-{$code} uam-shape-{$shape}"{$dim} loading="lazy" decoding="async" />';

// Placeholder avatar with initials (no image file needed)
Cot::$R['usersavatarment_initials'] = '<span class="uam-initials uam-{$code} uam-shape-{$shape}" style="--uam-hue:{$hue}" role="img" aria-label="{$alt}">{$initials}</span>';

// Profile header: cover with the avatar overlapping its bottom edge
Cot::$R['usersavatarment_header'] = '<div class="uam-header{$class}"><div class="uam-header-cover">{$cover}</div><div class="uam-header-avatar">{$avatar}</div></div>';

// Galleries are rendered from tpl/usersavatarment.gallery.tiles.tpl and tpl/usersavatarment.gallery.carousel.tpl
