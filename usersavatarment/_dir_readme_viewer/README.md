```markdown
# README Viewer для Cotonti

Плагин для CMF Cotonti v1.0 (и Siena 0.9.x), который добавляет в админ-панель кнопку **«Документация»** на страницу деталей любого расширения (модуля или плагина). Кнопка открывает README-файл расширения в браузере — безопасно, с проверкой прав, размеров и содержимого.

---

## Содержание

1. [Что делает плагин](#что-делает-плагин)
2. [Требования](#требования)
3. [Установка](#установка)
4. [Структура файлов плагина](#структура-файлов-плагина)
5. [Где плагин ищет README](#где-плагин-ищет-readme)
6. [Как пользоваться](#как-пользоваться)
7. [Как добавить кнопку в шаблон админки](#как-добавить-кнопку-в-шаблон-админки)
8. [Настройки плагина](#настройки-плагина)
9. [Безопасность](#безопасность)
10. [URL страницы просмотра](#url-страницы-просмотра)
11. [Примеры файлов документации](#примеры-файлов-документации)
12. [Локализация](#локализация)
13. [Права доступа](#права-доступа)
14. [Ограничения и известные особенности](#ограничения-и-известные-особенности)
15. [Удаление плагина](#удаление-плагина)
16. [Лицензия](#лицензия)
17. [Контакты](#контакты)

---

## Что делает плагин

1. **Добавляет кнопку «Документация»** в блок DETAILS страницы расширения в админке:
   - `admin.php?m=extensions&a=details&mod=page` — для модуля `page`
   - `admin.php?m=extensions&a=details&pl=contact` — для плагина `contact`

2. **Ищет README-файл** расширения по двум приоритетным местам (см. [раздел 5](#где-плагин-ищет-readme)).

3. **Безопасно открывает** найденный файл в браузере по адресу вида
   `index.php?e=readme_viewer&m=view&type=module&code=page`.

4. **Поддерживает три формата** документов:
   - `.md` — Markdown (рендерится в HTML);
   - `.html` — HTML (санитайзинг белым списком либо показ как код);
   - `.txt` — plain text (показывается в `<pre>`).

5. **Соблюдает правила безопасности**:
   - защита от path traversal;
   - защита от symlink-escape;
   - ограничение размера файла;
   - санитайзинг HTML;
   - проверка прав через ACL Cotonti;
   - проверка HTTPS-соединения.

---

## Требования

- **Cotonti** v1.0 (Verona) или v0.9.x (Siena) — плагин использует стандартные хуки `standalone` и `admin.extensions.details`.
- **PHP** 7.3+ (совместим с 8.x).
- **Расширения PHP**: `mbstring`, `dom` (входит в стандартную сборку), `json`.
- **Доступ по FTP** или файловый менеджер для размещения README-файлов.
- **Права суперадмина** для установки плагина.

---

## Установка

### Шаг 1. Загрузить файлы

Скопировать папку `readme_viewer` со всем содержимым в `plugins/`:

```
plugins/readme_viewer/
├── readme_viewer.setup.php
├── readme_viewer.php
├── readme_viewer.admin.extensions.details.php
├── inc/
│   ├── readme_viewer.functions.php
│   ├── readme_viewer.view.php
│   ├── readme_viewer.markdown.php
│   └── readme_viewer.resources.php
├── tpl/
│   └── readme_viewer.view.tpl
├── lang/
│   ├── readme_viewer.ru.lang.php
│   └── readme_viewer.en.lang.php
└── _dir_readme_viewer_list/
    ├── .htaccess
    └── index.html
```

### Шаг 2. Установить через админку

1. Войти в админ-панель как **суперадмин**.
2. Перейти: **Расширения** → в блоке «Плагины» найти **README Viewer**.
3. Нажать **«Установить»**.
4. Убедиться, что все части (parts) плагина активны.

### Шаг 3. Настроить (опционально)

Перейти: **Расширения** → **README Viewer** → **Настройки**. Значения по умолчанию безопасны, но можно скорректировать (см. [раздел 8](#настройки-плагина)).

### Шаг 4. Добавить кнопку в шаблон админки

Плагин сам по себе создаёт URL и назначает теги для шаблона. Осталось **однократно** добавить фрагмент в шаблон `admin.extensions.tpl` (см. [раздел 7](#как-добавить-кнопку-в-шаблон-админки)).

---

## Структура файлов плагина

| Файл | Назначение |
|------|-----------|
| `readme_viewer.setup.php` | Метаданные плагина: код, имя, версия, права по умолчанию, конфиг. |
| `readme_viewer.php` | Standalone-роутер (`?e=readme_viewer`), разбирает `m` и подключает режим. |
| `readme_viewer.admin.extensions.details.php` | Хук `admin.extensions.details` — назначает теги для кнопки в блоке DETAILS. |
| `inc/readme_viewer.functions.php` | Публичные функции поиска и безопасного чтения README. |
| `inc/readme_viewer.view.php` | Исполнитель режима `view` — рендерит страницу просмотра. |
| `inc/readme_viewer.markdown.php` | Конвертер Markdown → HTML и санитайзер HTML. |
| `inc/readme_viewer.resources.php` | Минимальный CSS страницы просмотра. |
| `tpl/readme_viewer.view.tpl` | XTemplate страницы просмотра. |
| `lang/readme_viewer.ru.lang.php` | Русская локализация. |
| `lang/readme_viewer.en.lang.php` | Английская локализация (fallback). |
| `_dir_readme_viewer_list/` | Централизованная библиотека README-файлов (2-й приоритет). |
| `_dir_readme_viewer_list/.htaccess` | Запрет листинга и прямого доступа к PHP. |
| `_dir_readme_viewer_list/index.html` | Заглушка от directory listing. |

---

## Где плагин ищет README

Поиск идёт строго по приоритетам: если файл нашёлся на первом уровне, второй не проверяется.

### Приоритет 1 — папка самого расширения

Администратор вручную создаёт по FTP папку `_dir_readme_viewer` **внутри папки расширения** и кладёт туда файл:

```
modules/<КОД_МОДУЛЯ>/_dir_readme_viewer/README.md
modules/<КОД_МОДУЛЯ>/_dir_readme_viewer/README.html
modules/<КОД_МОДУЛЯ>/_dir_readme_viewer/README.txt
modules/<КОД_МОДУЛЯ>/_dir_readme_viewer/readme.md
modules/<КОД_МОДУЛЯ>/_dir_readme_viewer/readme.html
modules/<КОД_МОДУЛЯ>/_dir_readme_viewer/readme.txt

plugins/<КОД_ПЛАГИНА>/_dir_readme_viewer/README.md
plugins/<КОД_ПЛАГИНА>/_dir_readme_viewer/README.html
plugins/<КОД_ПЛАГИНА>/_dir_readme_viewer/README.txt
plugins/<КОД_ПЛАГИНА>/_dir_readme_viewer/readme.md
plugins/<КОД_ПЛАГИНА>/_dir_readme_viewer/readme.html
plugins/<КОД_ПЛАГИНА>/_dir_readme_viewer/readme.txt
```

**Пример** для модуля `page`:

```
modules/page/_dir_readme_viewer/README.md
```

### Приоритет 2 — библиотека внутри плагина

Если у расширения нет своей папки `_dir_readme_viewer` (или в ней нет подходящего файла), плагин ищет файл в **своей** библиотеке:

```
plugins/readme_viewer/_dir_readme_viewer_list/<КОД>_README.md
plugins/readme_viewer/_dir_readme_viewer_list/<КОД>_README.html
plugins/readme_viewer/_dir_readme_viewer_list/<КОД>_README.txt
plugins/readme_viewer/_dir_readme_viewer_list/<КОД>_readme.md
plugins/readme_viewer/_dir_readme_viewer_list/<КОД>_readme.html
plugins/readme_viewer/_dir_readme_viewer_list/<КОД>_readme.txt
```

**Пример** для расширений `page` и `contact`:

```
plugins/readme_viewer/_dir_readme_viewer_list/page_README.md
plugins/readme_viewer/_dir_readme_viewer_list/contact_readme.html
```

### Правила поиска

- **Регистр расширений**: только строчные (`md`, `html`, `txt`). Файлы `README.MD`, `README.HTML` игнорируются.
- **Регистр имени**: только `README` (все заглавные) или `readme` (все строчные). `ReadMe.md`, `Readme.md`, `README2.md` игнорируются.
- **Приоритет по расширению внутри одного уровня**: сначала `.md`, потом `.html`, потом `.txt`. Если в одной папке лежит и `README.md`, и `README.html`, будет открыт первый.

### Если ничего не нашли

Кнопка «Документация» **не выводится** на странице деталей расширения. Это сделано намеренно: не мозолить глаза для расширений без документации.

---

## Как пользоваться

### Для администратора

1. Зайти в админку.
2. Открыть: **Расширения** → кликнуть по нужному расширению.
3. На странице деталей расширения найти кнопку **«Документация»** рядом с кнопками `Open`, `Administration`, `Configuration`, `Rights`, `Structure`.
4. Кликнуть — откроется новая вкладка с README-файлом.

### Для разработчика расширения

1. Создать в корне своего расширения папку `_dir_readme_viewer`.
2. Положить туда `README.md` (или `.html`, или `.txt`).
3. Установить/переустановить расширение (кнопка появится сама).

Пример для плагина `myplugin`:

```
plugins/myplugin/
├── myplugin.setup.php
├── myplugin.php
└── _dir_readme_viewer/
    └── README.md
```

---

## Как добавить кнопку в шаблон админки

Плагин назначает четыре тега:

| Тег | Значение |
|-----|----------|
| `{ADMIN_EXTENSIONS_HAS_DOC}` | `true` / `false` — есть ли README у расширения |
| `{ADMIN_EXTENSIONS_DOC_URL}` | URL страницы просмотра (или пустая строка) |
| `{ADMIN_EXTENSIONS_DOC_TITLE}` | Подсказка (title) — по умолчанию «Открыть документацию расширения» |
| `{ADMIN_EXTENSIONS_DOC_LABEL}` | Текст кнопки — по умолчанию «Документация» |

### Вариант A. Правка ядрового шаблона (не рекомендуется)

Файл: `system/admin/tpl/admin.extensions.tpl`

В блоке DETAILS, внутри `<div class="button-toolbar">`, **после** последней штатной кнопки (Structure):

```html
<!-- IF {ADMIN_EXTENSIONS_STRUCTURE_URL} -->
<a title="{PHP.L.Structure}" href="{ADMIN_EXTENSIONS_STRUCTURE_URL}" class="button large">{PHP.L.Structure}</a>
<!-- ENDIF -->

<!-- IF {ADMIN_EXTENSIONS_HAS_DOC} -->
<a title="{ADMIN_EXTENSIONS_DOC_TITLE}"
   href="{ADMIN_EXTENSIONS_DOC_URL}"
   class="button large"
   target="_blank"
   rel="noopener noreferrer">{ADMIN_EXTENSIONS_DOC_LABEL}</a>
<!-- ENDIF -->
</div>
<!-- ENDIF -->
```

> **Минус этого варианта**: правка потеряется при обновлении ядра.

### Вариант B. Переопределение в теме (рекомендуется)

1. Скопировать `system/admin/tpl/admin.extensions.tpl` в тему:
   ```
   themes/admin/<ВАША_АДМИН_ТЕМА>/admin.extensions.tpl
   ```
2. Внести ту же правку, что в варианте A.
3. Ядро само подхватит переопределение (см. `cot_tplfile()` в `system/functions.php`).

> Правка сохранится при обновлении ядра Cotonti.

### Вариант C. Fallback — кнопка для неустановленных расширений

Если хотите, чтобы кнопка была видна **даже для неустановленного** расширения (например, чтобы прочитать README перед установкой), вставьте тот же фрагмент в блок `<tr>` с классом `action`:

```html
<tr>
    <td colspan="2" class="action">
        <!-- IF {ADMIN_EXTENSIONS_HAS_DOC} -->
        <a title="{ADMIN_EXTENSIONS_DOC_TITLE}"
           href="{ADMIN_EXTENSIONS_DOC_URL}"
           class="button large"
           target="_blank"
           rel="noopener noreferrer">{ADMIN_EXTENSIONS_DOC_LABEL}</a>
        <!-- ENDIF -->

        <!-- IF !{PHP.isInstalled} AND {PHP.dependencies_satisfied} -->
        <a title="{PHP.L.adm_opt_install_explain}" href="{ADMIN_EXTENSIONS_INSTALL_URL}" class="button special large">{PHP.L.adm_opt_install}</a>
        <!-- ENDIF -->
        ...
    </td>
</tr>
```

---

## Настройки плагина

Перейти: **Расширения** → **README Viewer** → **Настройки**.

| Параметр | Тип | По умолчанию | Описание |
|----------|-----|--------------|----------|
| `rv_enforce_https` | radio (0/1) | `0` | `0` — мягкий режим (при HTTP показывать предупреждение, но файл открывать). `1` — жёсткий режим (при HTTP файл не открывать). |
| `rv_html_mode` | select | `sanitize` | `sanitize` — санитайзинг .html белым списком. `plain` — показывать .html как исходный код. |
| `rv_max_size` | string | `1048576` | Максимальный размер файла в байтах. 0 — без ограничений (не рекомендуется). |

### Примеры

**Разработка на локальном хосте** — оставить всё по умолчанию. `localhost` и `127.0.0.1` всегда считаются защищёнными.

**Продакшен с HTTPS** — `rv_enforce_https=1`, чтобы избежать утечки документов через HTTP.

**HTML-документация от доверенных расширений** — `rv_html_mode=sanitize` (по умолчанию). Если нужна 100% сохранность вёрстки — `plain`.

---

## Безопасность

Плагин следует принципам, заложенным в `cot_readraw()` из модуля `page`, и расширяет их.

### Защита от path traversal

Все пути проходят через `realpath()`. Реальный путь файла обязан лежать строго внутри базовой директории:

```php
$baseReal = realpath($dir);
$real     = realpath($candidate);

if (strpos($real, $baseReal . DIRECTORY_SEPARATOR) !== 0) {
    continue; // отсекаем ../ и symlink-escape
}
```

### Защита от симлинков

`realpath()` раскрывает симлинки. Если `README.md` в папке расширения — это симлинк на `/etc/passwd`, `realpath()` вернёт `/etc/passwd`, проверка `strpos` не пройдёт, файл не будет прочитан.

### Белый список расширений

Разрешены только `.md`, `.html`, `.txt`. Всё остальное (`README.php`, `README.sh` и т.п.) игнорируется — даже если имя начинается с `README`.

### Валидация `code` и `type` из URL

Параметр `code` проверяется регуляркой `^[a-z][a-z0-9_\-]*$` (макс. 64 символа). `type` — строго `module` или `plug`. Никакие пользовательские пути в URL не попадают.

### Ограничение размера

Конфиг `rv_max_size` (по умолчанию 1 МБ) защищает от попытки прочитать гигабайтный «README» и уронить PHP по памяти.

### Санитайзинг HTML

`.html`-документация проходит через `DOMDocument` с белым списком тегов и атрибутов:

- **Разрешённые теги**: `p, br, hr, h1-h6, ul, ol, li, pre, code, blockquote, strong, b, em, i, u, s, sub, sup, a, img, table, thead, tbody, tr, td, th, caption, span, div`.
- **Разрешённые атрибуты**: `class, id` на любом теге; `href, title, rel, target` на `<a>`; `src, alt, title, width, height` на `<img>`.
- **Значения `href` и `src`**: только `http://`, `https://`, `/`, `#`, `mailto:`.
- **Всё остальное** (`<script>`, `<style>`, `<iframe>`, `<object>`, `<embed>`, `<form>`, `on*` обработчики, `javascript:`, `data:`) удаляется.

### Markdown

Если в `lib/vendor` доступен `Parsedown` — используется он в `setSafeMode(true)`. Иначе — минимальный парсер: сначала `htmlspecialchars()`, потом ограниченная разметка. Исполняемых тегов появиться не может.

### HTTPS

При `rv_enforce_https=1` и запросе по HTTP файл не читается вовсе. `localhost` и `127.0.0.1` считаются защищёнными (для локальной разработки).

### Права доступа

Плагин сам защищён ACL Cotonti. По setup-файлу доступ есть только у суперадминов. Даже если кто-то угадает URL, без прав на `plug/readme_viewer` он получит 403.

---

## URL страницы просмотра

Плагин использует стандартный роутинг Cotonti (standalone-хук):

```
index.php?e=readme_viewer&m=view&type=<module|plug>&code=<КОД_РАСШИРЕНИЯ>
```

| Параметр | Значения | Описание |
|----------|----------|----------|
| `e` | `readme_viewer` | Код плагина (жёстко задан). |
| `m` | `view` | Режим. Любое другое значение сводится к `view`. |
| `type` | `module` \| `plug` | Тип расширения. |
| `code` | `<код>` | Код расширения (`page`, `contact`, `users`, …). |

### Примеры

- Документация модуля `page`:
  ```
  index.php?e=readme_viewer&m=view&type=module&code=page
  ```
- Документация плагина `contact`:
  ```
  index.php?e=readme_viewer&m=view&type=plug&code=contact
  ```

Если вы используете плагин ЧПУ (например, `urleditor`), URL может быть переписан в более короткий вид. Плагин `readme_viewer` от этого не зависит — он работает по стандартному роутингу.

---

## Примеры файлов документации

### Пример 1. `plugins/contact/_dir_readme_viewer/README.md`

Разместить в папке расширения `contact`:

```markdown
# Плагин Contact

Плагин формы обратной связи для Cotonti.

## Возможности

- Отправка писем на email администратора.
- Капча (настраивается).
- Настройка получателей.

## Установка

1. Загрузить папку `contact` в `plugins/`.
2. Установить через админку.
3. Настроить email в **Расширения → Contact → Настройки**.

## Использование

Открыть страницу `index.php?e=contact`.
```

### Пример 2. `plugins/readme_viewer/_dir_readme_viewer_list/page_README.md`

Если у модуля `page` нет своей папки `_dir_readme_viewer`, положить файл в библиотеку плагина с префиксом `page_`:

```markdown
# Модуль Page

Модуль «Страницы» — основной контент-модуль Cotonti.

## Категории

Категории страниц настраиваются в **Админка → Структура → Page**.

## Дополнительные поля

Добавляются в **Админка → Дополнительные поля → Page**.

## Шаблоны

- `page.tpl` — просмотр страницы;
- `page.list.tpl` — список страниц;
- `page.add.tpl` — форма добавления.
```

### Пример 3. HTML-документация

Файл `plugins/contact/_dir_readme_viewer/README.html`:

```html
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Contact</title></head>
<body>
    <h1>Плагин Contact</h1>
    <p>Форма обратной связи.</p>
    <h2>Установка</h2>
    <ol>
        <li>Загрузить в <code>plugins/contact</code>.</li>
        <li>Установить через админку.</li>
    </ol>
    <script>alert('этот скрипт будет вырезан санитайзером')</script>
</body>
</html>
```

При `rv_html_mode=sanitize` тег `<script>` будет удалён, остальное отрендерится. При `rv_html_mode=plain` весь код покажется как текст в `<pre>`.

### Пример 4. Plain text

Файл `plugins/contact/_dir_readme_viewer/README.txt`:

```
ПЛАГИН CONTACT
==============

Форма обратной связи.

УСТАНОВКА
---------
1. Загрузить папку contact в plugins/.
2. Установить через админку.
```

Отобразится в `<pre>` — безопасно, моноширинным шрифтом.

---

## Локализация

Плагин поддерживает русский и английский языки.

### Файлы

- `lang/readme_viewer.ru.lang.php` — русский.
- `lang/readme_viewer.en.lang.php` — английский (fallback).

### Строки, используемые на странице просмотра

| Ключ | Значение (ru) |
|------|--------------|
| `rv_open_doc` | Открыть документацию расширения |
| `rv_open_doc_short` | Документация |
| `rv_not_found` | Файл документации не найден. |
| `rv_insecure_warning` | Внимание: страница открыта по незащищённому HTTP-соединению. |
| `rv_error_too_large` | Файл документации слишком большой для отображения. |
| `rv_error_read_failed` | Не удалось прочитать файл документации. |

### Как добавить другой язык

1. Скопировать `lang/readme_viewer.en.lang.php` в `lang/readme_viewer.<КОД>.lang.php`.
2. Перевести строки.
3. Ничего в конфиге менять не нужно — `cot_langfile()` сам найдёт файл по `Cot::$usr['lang']`.

---

## Права доступа

### По умолчанию

В setup-файле:

```
Auth_guests=0
Lock_guests=RW12345A
Auth_members=0
Lock_members=RW12345A
```

Что это значит:

- **Гости** и **обычные члены** — доступа нет.
- **Суперадмины** — получают полный доступ автоматически при установке (см. `cot_extension_install()` в `system/extensions.php`).
- **Биты прав** заблокированы от изменения группами с уровнем ниже суперадмина.

### Как выдать доступ другим группам

1. Зайти: **Админка → Права**.
2. Выбрать плагин **readme_viewer** (`plug` → `readme_viewer`).
3. Проставить группе право **R** (чтение).

### Как запретить доступ суперадминам

Нельзя — `Lock_guests`/`Lock_members` = `RW12345A` блокирует все биты. Суперадмин всегда имеет доступ по определению (см. `$cot_auth_default_permit` в `system/auth.php`).

---

## Ограничения и известные особенности

1. **Кнопка не выводится, если README не найден** — это сделано намеренно. Если хотите принудительно её показать (с сообщением «не найдено» на странице), нужна правка `readme_viewer.admin.extensions.details.php` — заменить `($rvUrl !== null)` на `true`.

2. **Правка шаблона `admin.extensions.tpl`** требуется однократно. Плагин не правит шаблон автоматически — сознательно, чтобы не навязать пользователю скрытые изменения ядра.

3. **Регистр имён файлов строгий** — `README` или `readme`. `ReadMe.md`, `Readme.md` игнорируются. Это требование задачи.

4. **Приоритет по расширению** — `.md` перед `.html` перед `.txt`. Если в папке лежат все три, откроется `.md`.

5. **Ограничение размера** — 1 МБ по умолчанию. Для больших файлов — увеличить `rv_max_size` или положить документацию по частям.

6. **Кэширование Cotonti** — если включён статический кэш для страницы `readme_viewer`, содержимое может закэшироваться. В этом случае документ обновится не сразу после изменения файла — очистите кэш в **Админка → Кэш**.

7. **HTML-санитайзер** удаляет `<script>`, `<style>`, `<iframe>`, `<form>`, `on*` обработчики. Если документация использует сложную вёрстку — может отобразиться неидеально. Используйте `rv_html_mode=plain` в крайнем случае.

8. **Markdown-конвертер** — минимальный fallback поддерживает ограниченный набор разметки (заголовки, списки, жирный, курсив, код, ссылки). Если нужен полный Markdown — установите `erusev/parsedown` в `lib/vendor/` через Composer.

---

## Удаление плагина

### Полное удаление

1. **Админка → Расширения → README Viewer → Удалить**.
2. Удалить папку `plugins/readme_viewer/` по FTP.
3. Удалить `_dir_readme_viewer` из папок расширений, если они больше не нужны:

```
modules/<КОД>/_dir_readme_viewer/
plugins/<КОД>/_dir_readme_viewer/
```

4. Удалить правку из шаблона `admin.extensions.tpl` (или переопределения в теме).
5. Очистить кэш: **Админка → Кэш → Очистить**.

### Что удаляется автоматически

При деинсталляции ядро Cotonti само:

- удаляет записи из `cot_plugins` (все hooks-биндинги);
- удаляет записи из `cot_config` (настройки плагина);
- удаляет записи из `cot_auth` (права по `plug/readme_viewer`).

### Что нужно удалить вручную

- Папку `plugins/readme_viewer/` (файлы не удаляются ядром).
- Правку в шаблоне `admin.extensions.tpl`.
- Папки `_dir_readme_viewer` внутри расширений (если они создавались только для этого плагина).

---

## Лицензия

BSD-3-Clause. См. `License.txt` в корне Cotonti.

---

## Контакты

- **Автор**: webitproff
- **Репозиторий**: _(укажите ссылку на свой репозиторий)_
- **Поддержка**: _(форум или email)_

При обнаружении ошибок или с предложениями — создавайте issue в репозитории.

---

## Приложение А. Полный список файлов плагина

```
plugins/readme_viewer/
├── readme_viewer.setup.php                     — метаданные и конфиг
├── readme_viewer.php                           — standalone-роутер
├── readme_viewer.admin.extensions.details.php  — хук admin.extensions.details
├── inc/
│   ├── readme_viewer.functions.php             — функции поиска/чтения
│   ├── readme_viewer.view.php                  — режим view
│   ├── readme_viewer.markdown.php              — Markdown + санитайзер
│   └── readme_viewer.resources.php             — CSS
├── tpl/
│   └── readme_viewer.view.tpl                  — шаблон страницы
├── lang/
│   ├── readme_viewer.ru.lang.php               — русский
│   └── readme_viewer.en.lang.php               — английский
└── _dir_readme_viewer_list/
    ├── .htaccess                               — запрет листинга/PHP
    └── index.html                              — заглушка
```

## Приложение Б. Быстрый старт для разработчика расширения

```bash
# В корне вашего расширения:
mkdir -p _dir_readme_viewer
echo "# Мой плагин" > _dir_readme_viewer/README.md
echo "" >> _dir_readme_viewer/README.md
echo "Описание." >> _dir_readme_viewer/README.md
```

Установить/переустановить расширение. Кнопка «Документация» появится автоматически.

## Приложение В. Быстрый старт для администратора

1. Установить плагин.
2. Добавить фрагмент в шаблон `admin.extensions.tpl` (см. [раздел 7](#как-добавить-кнопку-в-шаблон-админки)).
3. Для любого расширения, у которого хотите видеть документацию:
   - создать `_dir_readme_viewer/README.md` в папке расширения;
   - **или** положить файл `<КОД>_README.md` в `plugins/readme_viewer/_dir_readme_viewer_list/`.
4. Открыть страницу расширения в админке — кнопка «Документация» на месте.
```