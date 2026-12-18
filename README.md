# bv.snippets.ib

Модуль для 1С-Битрикс: конструктор контентных блоков, составное свойство инфоблоков и составное пользовательское поле разделов (UF).

## Что делает модуль

Модуль даёт менеджерам возможность собирать контент из заранее описанных разработчиком **сниппетов** — набора полей с фиксированной схемой — и выводить собранное на сайте, не правя код.

- **Составное свойство инфоблоков** (`USER_TYPE = BV_SNIPPETS_IB`) и **пользовательское поле разделов** (`USER_TYPE_ID = bv_snippets_ib`). В форме-elementа и в форме раздела открывается один и тот же визуальный билдер.
- **Билдер блоков**: добавление блоков из сниппетов, удаление, сортировка перетаскиванием, сворачивание, галочка видимости, поиск и фильтр по разделам, вложенные группы полей, загрузка файлов и изображений, HTML-редактор.
- **Схемы полей** задаются кодом и редактируются в админке: `string`, `text`, `html`, `file`, `image`, `list`, `bool`, `date`, `time`, `group` (группы могут быть вложенными).
- **Разделы сниппетов** для группировки и **сохранённые шаблоны** блоков (быстрое заполнение схемы данными).
- **Выбор вёрстки у каждого блока**: `none` (не выводить), `default` (заглушка) или кодовый шаблон, привязанный к сниппету.
- **Данные хранятся в JSON** в значении свойства/UF-поля; на сайте читаются через `Property::getBlocks()`.
- **Инфоблок «Контент»**: элементы-блоки выводятся маркером `#CONTENT_код_элемента#` в любом тексте страницы — замена происходит на `main:OnEndBufferContent`, поэтому работает и внутри закэшированных компонентов. Так же доступен программный вывод `Content::render('код')`.
- **Кодовые шаблоны** (`render.php`, `style.css`, `script.js`, `manifest.php`) лежат в `local/templates/.default/content_blocks/<код>/`; их статика подключается автоматически при рендере блока, с версионированием по `mtime`.
- **Установка и синхронизация** создают таблицы, тип ИБ, инфоблок «Контент» и свойство `CONTENT`, копируют админ-страницы и ассеты; повторный запуск ничего не перезаписывает из того, что уже было создано/изменено.

## Структура

| Часть | Файлы |
|---|---|
| Точка входа, autoload, обработчики | `include.php`, `.settings.php`, `default_option.php` |
| Установка / удаление | `install/index.php`, `install/step.php`, `install/version.php` |
| Админка сниппетов, разделов и шаблонов | `admin/bv_snippets_ib_*.php`, `admin/menu.php` |
| Свойство инфоблока и UF-поле | `lib/property.php`, `lib/userfield.php`, `lib/fieldtypes.php`, `lib/builder.php` |
| Хранение и менеджеры | `lib/snippettable.php`, `lib/snippetmanager.php`, `lib/sectiontable.php`, `lib/sectionmanager.php`, `lib/template.php`, `lib/templatemanager.php` |
| Контент и кодовые шаблоны | `lib/content.php`, `lib/contenttemplateregistry.php`, `content_blocks/default/` |
| Синхронизация файлов и загрузка | `lib/assets.php`, `tools/upload.php`, `assets/` |

Пространство имён PHP — `Bv\Snippets\Ib`, ID модуля — `bv.snippets.ib`.

## Установка

1. Скопируйте папку в `/local/modules/bv.snippets.ib`.
2. Установите модуль через **Настройки → Настройки продукта → Модули**.
3. Откройте `/bitrix/admin/bv_snippets_ib_snippets.php?lang=ru` и создайте сниппеты.

При установке создаются таблицы БД, тип ИБ `bv_snippets`, инфоблок с кодом `content`, свойство `CONTENT` и копируются админ-страницы в `/bitrix/admin`, JS/CSS — в `/bitrix/js/bv/snippets/ib/`.

## Использование

### Свойство инфоблока

Создайте в инфоблоке свойство типа «Сниппеты» (`USER_TYPE = BV_SNIPPETS_IB`), в настройках выберите доступные сниппеты (пусто — все активные). В форме элемента появится билдер.

```php
$blocks = \Bv\Snippets\Ib\Property::getBlocks($arResult['PROPERTIES']['CONTENT']['VALUE'], true);
```

### Пользовательское поле разделов

Тип поля «Конструктор контентных блоков (BV Snippets)» (`USER_TYPE_ID = bv_snippets_ib`) регистрируется через событие `main:OnUserTypeBuildList`. Добавьте пользовательское поле для сущности `IBLOCK_<id>_SECTION`; значение хранится в `b_uts_iblock_<id>_section` одной JSON-строкой.

```php
$blocks = \Bv\Snippets\Ib\Property::getBlocks($arResult['UF_BLOCKS']);
```

### Вывод на странице

Маркер в любом тексте:

```
#CONTENT_код_элемента#
```

Или из шаблона/компонента:

```php
echo \Bv\Snippets\Ib\Content::render('код_элемента');
```

### Кодовый шаблон

Папка `local/templates/.default/content_blocks/<код>/`:

- `manifest.php` — `return ['name' => 'Название', 'snippets' => ['код_сниппета']];`
- `render.php` — вёрстка; доступны `$data`, `$fields`, `$element`, `$snippetName`, `$snippetCode`, `$templateName`
- `style.css`, `script.js` — подключаются автоматически
- `img/`, `vendor/` — ресурсы шаблона

В `render.php` экранируйте данные менеджера через `htmlspecialcharsbx()`. Если шаблон не выбран или `render.php` отсутствует — выводится заглушка `default`.

## Таблицы БД

| Таблица | Назначение |
|---|---|
| `bv_snippets_ib_snippet` | сниппеты: код, имя, раздел, схема полей (`SCHEMA_DATA`), шаблон по умолчанию |
| `bv_snippets_ib_section` | разделы для группировки сниппетов |
| `bv_snippets_ib_template` | сохранённые шаблоны заполнения блоков |

## Ассеты

Источник — файлы внутри модуля в `assets/js` и `assets/css`. Установщик копирует их в `/bitrix/js/bv/snippets/ib/`. Кнопка «Синхронизировать файлы модуля» на странице настроек модуля повторяет копирование и создаёт недостающие структуру и кодовые шаблоны; существующие рабочие копии шаблонов не перезаписываются.

При обновлении не удаляйте модуль через админку: `UnInstallDB` удаляет таблицы вместе со всеми сниппетами. Замените папку модуля и скопируйте ассеты вручную.

## Лицензия

MIT License

Copyright (c) 2026 BV Snippets

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
# bv.snippets.ib
