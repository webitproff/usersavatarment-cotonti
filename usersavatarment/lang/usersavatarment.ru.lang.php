<?php
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.ru.lang.php
 *
 * Path:     plugins/usersavatarment/lang/usersavatarment.ru.lang.php
 * Purpose:  Russian language file (plugin info, settings, admin panel, widget, error messages, JS strings)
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
$L['info_desc'] = 'Аватары, обложки профиля и фотогалереи пользователей. Кадрирование в браузере, конвертация в WebP, собственные таблицы БД';
$L['info_notes'] = 'Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+';

$L['usersavatarment_title'] = $L['info_name'];
$L['usersavatarment_desc']  = $L['info_desc'];
$L['usersavatarment_name']  = $L['info_name'];

// ===== HELP INFO =====

$L['usersavatarment_help'] = 'Типы изображений, статистика, возможности сервера, модерация и обслуживание.';


// ===== SETTINGS =====
$L['cfg_max_upload_mb'] = 'Максимальный размер файла (МБ)';
$L['cfg_webp_quality'] = 'Качество WebP (стартовое, 60-95)';
$L['cfg_max_output_kb'] = 'Целевой максимальный размер сохранённого изображения (КБ)';
$L['cfg_max_output_kb_hint'] = 'Качество автоматически снижается, пока изображение не уложится';
$L['cfg_max_megapixels'] = 'Максимальное разрешение исходника (мегапиксели)';
$L['cfg_max_megapixels_hint'] = 'Защита от «бомб декомпрессии»';
$L['cfg_thumb_size'] = 'Размер миниатюры, длинная сторона (px), 0 = без миниатюр';
$L['cfg_uploads_per_hour'] = 'Максимум загрузок на пользователя в час (0 = без лимита)';
$L['cfg_upload_dir'] = 'Каталог загрузок (относительно корня сайта)';
$L['cfg_use_imagick'] = 'Использовать Imagick для HEIC/HEIF, AVIF, TIFF, если GD их не читает';
$L['cfg_load_css'] = 'Подключать CSS плагина на всех страницах';
$L['cfg_load_css_hint'] = 'Нужно для аватаров-инициалов и форм изображений';
$L['cfg_gallery_template'] = 'Шаблон галереи по умолчанию (плитки / карусель)';
$L['cfg_fancybox'] = 'Привязывать лайтбокс Fancybox к изображениям галереи';
$L['cfg_fancybox_hint'] = 'Fancybox должна подключать тема. Выключите, если тема уже биндит [data-fancybox], иначе клик откроет два лайтбокса';

// ===== ERRORS =====
$L['usersavatarment_err_unknown'] = 'Что-то пошло не так. Попробуйте ещё раз.';
$L['usersavatarment_err_auth'] = 'Войдите в аккаунт.';
$L['usersavatarment_err_forbidden'] = 'У вас нет прав на это действие.';
$L['usersavatarment_err_token'] = 'Токен безопасности устарел. Обновите страницу и повторите.';
$L['usersavatarment_err_method'] = 'Некорректный запрос.';
$L['usersavatarment_err_too_large_php'] = 'Файл больше, чем разрешает сервер (upload_max_filesize / post_max_size).';
$L['usersavatarment_err_too_large_cfg'] = 'Файл слишком большой (максимум %d МБ).';
$L['usersavatarment_err_partial'] = 'Загрузка прервана. Попробуйте ещё раз.';
$L['usersavatarment_err_no_file'] = 'Файл не получен.';
$L['usersavatarment_err_bad_name'] = 'Недопустимое имя файла.';
$L['usersavatarment_err_blacklisted'] = 'Этот тип файла запрещён.';
$L['usersavatarment_err_bad_format'] = 'Неподдерживаемый формат изображения.';
$L['usersavatarment_err_corrupt'] = 'Изображение повреждено или не читается.';
$L['usersavatarment_err_too_many_pixels'] = 'Разрешение изображения слишком большое (максимум %d Мп).';
$L['usersavatarment_err_too_small'] = 'Изображение слишком маленькое (минимум %d px по длинной стороне).';
$L['usersavatarment_err_heic_unsupported'] = 'HEIC/HEIF не поддерживается этим сервером. На iPhone выберите Настройки > Камера > Форматы > Наиболее совместимые или загрузите JPG.';
$L['usersavatarment_err_no_webp'] = 'На сервере нет поддержки WebP (GD).';
$L['usersavatarment_err_quota'] = 'Лимит достигнут: максимум %d изображений этого типа.';
$L['usersavatarment_err_rate'] = 'Слишком много загрузок. Повторите позже.';
$L['usersavatarment_err_busy'] = 'Сервер занят, повторите через несколько секунд.';
$L['usersavatarment_err_save_failed'] = 'Не удалось сохранить изображение.';
$L['usersavatarment_err_bad_type'] = 'Неизвестный тип изображения.';
$L['usersavatarment_err_not_found'] = 'Изображение не найдено.';
$L['usersavatarment_err_bad_order'] = 'Некорректный порядок.';
$L['usersavatarment_err_type_code'] = 'Код должен начинаться с буквы и содержать только a-z, 0-9 и _ (2-32 символа).';
$L['usersavatarment_err_type_ratio'] = 'Недопустимое соотношение сторон.';
$L['usersavatarment_err_type_exists'] = 'Тип с таким кодом уже существует.';
$L['usersavatarment_saved'] = 'Сохранено';
$L['usersavatarment_removed_n'] = 'Удалено изображений: %d';
$L['usersavatarment_import_result'] = 'Импортировано: %d, пропущено: %d';
$L['usersavatarment_stat_images'] = 'Изображений';
$L['usersavatarment_stat_images_short'] = 'шт.';
$L['usersavatarment_stat_users'] = 'Пользователей с изображениями';
$L['usersavatarment_stat_disk'] = 'Место на диске';
$L['usersavatarment_stat_saved'] = 'Экономия к оригиналам';
$L['usersavatarment_caps'] = 'Возможности сервера';
$L['usersavatarment_cap_fail'] = 'Проблема';
$L['usersavatarment_cap_none'] = 'Недоступно';
$L['usersavatarment_max_upload'] = 'Максимальный размер файла';
$L['usersavatarment_formats'] = 'Допустимые форматы';
$L['usersavatarment_whitelist'] = 'Белый список (расширения)';
$L['usersavatarment_blacklist'] = 'Чёрный список (всегда отклоняются)';
$L['usersavatarment_formats_hint'] = 'Списки — переменные $whitelist и $blacklist в inc/usersavatarment.image.php. Каждое изображение конвертируется в WebP, оригинал удаляется.';
$L['usersavatarment_types'] = 'Типы изображений';
$L['usersavatarment_code'] = 'Код';
$L['usersavatarment_name'] = 'Название';
$L['usersavatarment_width'] = 'Макс. ширина';
$L['usersavatarment_height'] = 'Макс. высота';
$L['usersavatarment_ratio'] = 'Соотношение';
$L['usersavatarment_max_items'] = 'Макс. шт.';
$L['usersavatarment_minpx'] = 'Мин. размер';
$L['usersavatarment_shape'] = 'Форма';
$L['usersavatarment_sort'] = 'Порядок';
$L['usersavatarment_on'] = 'Вкл';
$L['usersavatarment_confirm_type_remove'] = 'Удалить этот тип вместе со ВСЕМИ его изображениями?';
$L['usersavatarment_types_hint'] = 'Макс. шт. = 1: новая загрузка заменяет старую (аватар, обложка). Больше 1: галерея с главным изображением. Теги: {USERS_..._CODE}, _SRC, _THUMB_SRC, _HAS, _COUNT.';
$L['usersavatarment_import'] = 'Импорт из «userimages»';
$L['usersavatarment_import_hint'] = 'Конвертирует файлы user_avatar / user_photo старого плагина в WebP и добавляет сюда. Старые файлы не трогаются. Работает пакетами: нажимайте повторно до завершения.';
$L['usersavatarment_import_run'] = 'Импортировать следующий пакет';
$L['usersavatarment_import_continue'] = 'продолжение после пользователя';
$L['usersavatarment_cleanup'] = 'Очистка «осиротевших»';
$L['usersavatarment_cleanup_hint'] = 'Удаляет изображения несуществующих пользователей.';
$L['usersavatarment_cleanup_run'] = 'Очистить';
$L['usersavatarment_recent'] = 'Последние загрузки';
$L['usersavatarment_filter_uid'] = 'ID пользователя';
$L['usersavatarment_original'] = 'размер и формат оригинала';
$L['usersavatarment_confirm_delete'] = 'Удалить это изображение?';
$L['usersavatarment_shape_circle'] = 'Круг';
$L['usersavatarment_shape_rounded'] = 'Скруглённая';
$L['usersavatarment_shape_rect'] = 'Прямоугольник';
$L['usersavatarment_ratio_free'] = 'Свободное';
$L['usersavatarment_type_avatar'] = 'Аватар';
$L['usersavatarment_type_cover'] = 'Обложка профиля';
$L['usersavatarment_type_photo'] = 'Фото';
$L['usersavatarment_change_cover'] = 'Сменить обложку';
$L['usersavatarment_change_avatar'] = 'Сменить аватар';
$L['usersavatarment_drop_title'] = 'Перетащите изображение сюда, вставьте из буфера или';
$L['usersavatarment_choose'] = 'Выбрать файл';
$L['usersavatarment_camera'] = 'Сделать фото';
$L['usersavatarment_up_to'] = 'до';
$L['usersavatarment_js_view'] = 'Открыть';
$L['usersavatarment_js_primary'] = 'Главное';
$L['usersavatarment_js_left'] = 'Влево';
$L['usersavatarment_js_right'] = 'Вправо';
$L['usersavatarment_js_setprimary'] = 'Сделать главным';
$L['usersavatarment_js_caption'] = 'Изменить подпись';
$L['usersavatarment_js_captionph'] = 'Подпись';
$L['usersavatarment_js_delete'] = 'Удалить';
$L['usersavatarment_js_cancel'] = 'Отмена';
$L['usersavatarment_js_apply'] = 'Применить';
$L['usersavatarment_js_croptitle'] = 'Настройте изображение';
$L['usersavatarment_js_rotl'] = 'Повернуть влево';
$L['usersavatarment_js_rotr'] = 'Повернуть вправо';
$L['usersavatarment_js_zoom'] = 'Масштаб';
$L['usersavatarment_js_crophint'] = 'Перетаскивайте, масштабируйте колесом или щипком';
$L['usersavatarment_js_toolarge'] = 'Файл слишком большой (максимум {max} МБ)';
$L['usersavatarment_js_notimage'] = 'Это не изображение';
$L['usersavatarment_js_optimizing'] = 'Оптимизация...';
$L['usersavatarment_js_uploading'] = 'Загрузка...';
$L['usersavatarment_js_server'] = 'Конвертирует сервер';
$L['usersavatarment_js_saved'] = 'Сохранено';
$L['usersavatarment_js_dup'] = 'Это изображение уже загружено';
$L['usersavatarment_js_confirm'] = 'Удалить это изображение?';
$L['usersavatarment_js_quota'] = 'Лимит достигнут: максимум {max} изображений';
$L['usersavatarment_js_counter'] = '{n} / {max}';
$L['usersavatarment_js_network'] = 'Ошибка сети. Проверьте соединение.';
$L['usersavatarment_js_deleted'] = 'Удалено';
$L['usersavatarment_gallery_prev'] = 'Предыдущее фото';
$L['usersavatarment_gallery_next'] = 'Следующее фото';

$L['usersavatarment_reorg'] = 'Реорганизация файлов';
$L['usersavatarment_reorg_hint'] = 'Переносит файлы из старой структуры (тип/0/файл) в папки пользователей (тип/0/ID/файл) и обновляет базу. Работает пакетами: нажимайте повторно до завершения (страница покажет, с какого места продолжение).';
$L['usersavatarment_reorg_run'] = 'Перенести следующий пакет';
$L['usersavatarment_reorg_result'] = 'Перенесено: %d, пропущено: %d';
