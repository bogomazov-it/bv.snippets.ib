<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

global $APPLICATION;
$module_id = 'bv.snippets.ib';

if ($APPLICATION->GetGroupRight($module_id) >= 'R') {
    return [
        [
            'parent_menu' => 'global_menu_content',
            'section' => 'bv_snippets_ib',
            'sort' => 500,
            'text' => 'Сниппеты конструктора (BV Snippets)',
            'title' => 'Управление сниппетами и контентными блоками',
            'url' => 'bv_snippets_ib_snippets.php?lang=' . LANGUAGE_ID,
            'more_url' => [
                'bv_snippets_ib_snippets.php',
            ],
            'icon' => 'iblock_menu_icon',
            'page_icon' => 'iblock_page_icon',
        ],
        [
            'parent_menu' => 'global_menu_content',
            'section' => 'bv_snippets_ib',
            'sort' => 510,
            'text' => 'Разделы сниппетов (BV Snippets)',
            'title' => 'Разделы для группировки сниппетов в конструкторе',
            'url' => 'bv_snippets_ib_sections.php?lang=' . LANGUAGE_ID,
            'more_url' => [
                'bv_snippets_ib_sections.php',
            ],
            'icon' => 'iblock_menu_icon',
            'page_icon' => 'iblock_page_icon',
        ],
        [
            'parent_menu' => 'global_menu_content',
            'section' => 'bv_snippets_ib',
            'sort' => 520,
            'text' => 'Шаблоны сниппетов (BV Snippets)',
            'title' => 'Заполненные шаблоны блоков для конструктора',
            'url' => 'bv_snippets_ib_templates.php?lang=' . LANGUAGE_ID,
            'more_url' => [
                'bv_snippets_ib_templates.php',
            ],
            'icon' => 'iblock_menu_icon',
            'page_icon' => 'iblock_page_icon',
        ],
    ];
}

return false;
