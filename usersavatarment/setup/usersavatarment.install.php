<?php
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.install.php
 *
 * Path:     plugins/usersavatarment/setup/usersavatarment.install.php
 * Purpose:  Runs after the SQL install: seeds the default image types (avatar, cover, photo gallery)
 *           and prepares the protected upload directory.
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

cot_usersavatarment_seed_types();
cot_usersavatarment_ensure_dir();
