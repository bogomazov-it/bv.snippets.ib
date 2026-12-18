<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\Application;
use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;

final class Content
{
    public const IBLOCK_TYPE_ID = 'bv_snippets';
    public const IBLOCK_CODE = 'content';
    public const PROPERTY_CODE = 'CONTENT';

    public const DEFAULT_TEMPLATE_CODE = 'default';

    private static ?int $iblockId = null;
    private static array $queuedAssets = [];

    public static function ensureInfoblock(): array
    {
        static $done = false;

        if ($done) {
            return [];
        }
        $done = true;

        if (!Loader::includeModule('iblock')) {
            return [];
        }

        SnippetManager::ensureTable();

        $created = [];

        if (self::ensureType()) {
            $created[] = 'тип ИБ «' . self::IBLOCK_TYPE_ID . '»';
        }

        [$iblockId, $iblockCreated] = self::ensureIblock();
        if ($iblockCreated) {
            $created[] = 'инфоблок «' . self::IBLOCK_CODE . '»';
        }

        if ($iblockId > 0 && self::ensureProperty($iblockId)) {
            $created[] = 'свойство ' . self::PROPERTY_CODE;
        }

        return $created;
    }

    private static function ensureType(): bool
    {
        if (\CIBlockType::GetList([], ['=ID' => self::IBLOCK_TYPE_ID])->Fetch()) {
            return false;
        }

        $langs = [];
        $bySort = 'sort';
        $byOrder = 'asc';
        $rs = \CLanguage::GetList($bySort, $byOrder);
        while ($lang = $rs->Fetch()) {
            $langs[$lang['LID']] = [
                'NAME' => 'Сниппеты (BV Snippets)',
                'SECTION_NAME' => 'Разделы',
                'ELEMENT_NAME' => 'Элементы',
            ];
        }

        $ob = new \CIBlockType();
        return (bool)$ob->Add([
            'ID' => self::IBLOCK_TYPE_ID,
            'SECTIONS' => 'N',
            'IN_RSS' => 'N',
            'SORT' => 500,
            'LANG' => $langs,
        ]);
    }

    private static function ensureIblock(): array
    {
        $existing = \CIBlock::GetList(
            [],
            ['=CODE' => self::IBLOCK_CODE, 'CHECK_PERMISSIONS' => 'N']
        )->Fetch();

        if ($existing) {
            return [(int)$existing['ID'], false];
        }

        $siteIds = [];
        $rs = \CSite::GetList($bySort = 'sort', $byOrder = 'asc');
        while ($site = $rs->Fetch()) {
            $siteIds[] = $site['LID'];
        }

        $ob = new \CIBlock();
        $id = $ob->Add([
            'ACTIVE' => 'Y',
            'NAME' => 'Контент',
            'CODE' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::IBLOCK_TYPE_ID,
            'SORT' => 500,
            'GROUP_ID' => ['2' => 'R'],
            'SITE_ID' => $siteIds ?: ['s1'],
            'WORKFLOW' => 'N',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'ELEMENT_NAME' => 'Элемент',
            'ELEMENTS_NAME' => 'Элементы',
            'ELEMENT_ADD' => 'Добавить элемент',
            'ELEMENT_EDIT' => 'Изменить элемент',
            'ELEMENT_DELETE' => 'Удалить элемент',
        ]);

        self::$iblockId = null;

        return [(int)$id, $id > 0];
    }

    private static function ensureProperty(int $iblockId): bool
    {
        $existing = \CIBlockProperty::GetList(
            [],
            ['IBLOCK_ID' => $iblockId, '=CODE' => self::PROPERTY_CODE, 'CHECK_PERMISSIONS' => 'N']
        )->Fetch();

        if ($existing) {
            return false;
        }

        $ob = new \CIBlockProperty();
        return (bool)$ob->Add([
            'ACTIVE' => 'Y',
            'NAME' => 'Блоки (конструктор BV Snippets)',
            'CODE' => self::PROPERTY_CODE,
            'SORT' => 100,
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'BV_SNIPPETS_IB',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SEARCHABLE' => 'N',
            'IBLOCK_ID' => $iblockId,
        ]);
    }

    public static function iblockId(): int
    {
        if (self::$iblockId !== null) {
            return self::$iblockId;
        }

        self::$iblockId = 0;

        if (Loader::includeModule('iblock')) {
            $row = \CIBlock::GetList(
                [],
                ['=CODE' => self::IBLOCK_CODE, 'CHECK_PERMISSIONS' => 'N', 'ACTIVE' => 'Y']
            )->Fetch();

            if ($row) {
                self::$iblockId = (int)$row['ID'];
            }
        }

        return self::$iblockId;
    }

    public static function render(string $code): string
    {
        $code = trim($code);

        if ($code === '') {
            return '';
        }

        $iblockId = self::iblockId();

        if ($iblockId <= 0 || !Loader::includeModule('iblock')) {
            return '';
        }

        $rs = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                '=CODE' => $code,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            ['ID', 'IBLOCK_ID', 'NAME', 'CODE']
        );

        $element = $rs->GetNextElement();

        if (!$element) {
            return '';
        }

        $fields = $element->GetFields();
        $props = $element->GetProperties();
        $blocks = Property::getBlocks(
            (string)($props[self::PROPERTY_CODE]['VALUE'] ?? '')
        );

        $html = '';

        foreach ($blocks as $block) {
            if (!is_array($block) || !empty($block['hidden'])) {
                continue;
            }

            $html .= self::renderBlock($block, $fields);
        }

        return $html;
    }

    private static function renderBlock(array $block, array $element): string
    {
        $snippetCode = strtolower(trim((string)($block['snippet_code'] ?? '')));
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];

        $snippet = self::snippetMap()[$snippetCode] ?? null;
        $snippetName = (string)($snippet['NAME'] ?? $snippetCode);
        $schemaFields = is_array($snippet['SCHEMA']['fields'] ?? null)
            ? $snippet['SCHEMA']['fields']
            : [];

        $templateCode = strtolower(trim((string)($block['template_code'] ?? '')));

        if ($templateCode === 'none') {
            return '';
        }

        if ($templateCode === '' && $snippet) {
            $templateCode = strtolower((string)($snippet['TEMPLATE_CODE'] ?? ''));
        }

        if ($templateCode === '' && $snippetCode !== '') {
            foreach (ContentTemplateRegistry::all() as $tplCode => $tpl) {
                if (in_array($snippetCode, $tpl['SNIPPETS'], true)) {
                    $templateCode = strtolower($tplCode);
                    break;
                }
            }
        }

        if ($templateCode !== '' && ContentTemplateRegistry::exists($templateCode)) {
            $dir = ContentTemplateRegistry::dir($templateCode);
            $templateName = ContentTemplateRegistry::all()[$templateCode]['NAME'];
        } else {
            $dir = ContentTemplateRegistry::dir(self::DEFAULT_TEMPLATE_CODE);
            $templateName = 'Заглушка';
        }

        if (!is_file($dir . '/render.php')) {
            return self::fallbackHtml($snippetName, $snippetCode, $data);
        }

        self::queueAssets($dir);

        return self::includeRender($dir . '/render.php', [
            'data' => $data,
            'fields' => $schemaFields,
            'element' => $element,
            'snippetName' => $snippetName,
            'snippetCode' => $snippetCode,
            'templateName' => $templateName,
        ]);
    }

    private static function snippetMap(): array
    {
        static $map = null;

        if ($map !== null) {
            return $map;
        }

        $map = [];

        foreach (SnippetManager::all(true) as $row) {
            $map[strtolower((string)$row['CODE'])] = $row;
        }

        return $map;
    }

    private static function includeRender(string $renderFile, array $vars): string
    {
        extract($vars, EXTR_SKIP);

        ob_start();

        try {
            include $renderFile;
        } catch (\Throwable $e) {
            return '<div style="border:2px dashed #c00;padding:16px;color:#c00">'
                . 'Ошибка вывода блока «' . htmlspecialcharsbx((string)($vars['snippetName'] ?? '')) . '»: '
                . htmlspecialcharsbx($e->getMessage())
                . '</div>';
        }

        return (string)ob_get_clean();
    }

    private static function fallbackHtml(string $snippetName, string $snippetCode, array $data): string
    {
        return '<div style="border:2px dashed #999;padding:16px;margin:16px 0;background:#fafafa">'
            . '<strong>' . htmlspecialcharsbx($snippetName) . '</strong> '
            . '<code>' . htmlspecialcharsbx($snippetCode) . '</code>'
            . '<div style="color:#777;margin-top:4px">Блоков в данных: ' . count($data) . '</div>'
            . '</div>';
    }

    public static function replaceMarkers(&$content): void
    {
        if (!is_string($content)) {
            return;
        }

        if (defined('ADMIN_SECTION') && ADMIN_SECTION === true) {
            return;
        }

        if (strpos($content, '#CONTENT_') !== false) {
            $content = preg_replace_callback(
                '/#CONTENT_([a-z0-9_.\-]+)#/iu',
                static function (array $m): string {
                    try {
                        return Content::render($m[1]);
                    } catch (\Throwable $e) {
                        return '';
                    }
                },
                $content
            );
        }

        self::injectAssets($content);
    }

    public static function registerEventHandler(): void
    {
        foreach (
            EventManager::getInstance()->findEventHandlers(
                'main',
                'OnEndBufferContent'
            ) as $handler
        ) {
            if (
                strtolower((string)($handler['TO_MODULE_ID'] ?? '')) === 'bv.snippets.ib'
                && strtolower((string)($handler['TO_CLASS'] ?? '')) === strtolower(self::class)
                && strtolower((string)($handler['TO_METHOD'] ?? '')) === 'replacemarkers'
            ) {
                return;
            }
        }

        EventManager::getInstance()->registerEventHandlerCompatible(
            'main',
            'OnEndBufferContent',
            'bv.snippets.ib',
            self::class,
            'replaceMarkers'
        );
    }

    public static function unregisterEventHandler(): void
    {
        EventManager::getInstance()->unRegisterEventHandler(
            'main',
            'OnEndBufferContent',
            'bv.snippets.ib',
            self::class,
            'replaceMarkers'
        );
    }

    private static function queueAssets(string $dir): void
    {
        foreach (['style.css' => 'css', 'script.js' => 'js'] as $file => $type) {
            if (!is_file($dir . '/' . $file)) {
                continue;
            }

            $url = str_replace(
                Application::getDocumentRoot(),
                '',
                $dir . '/' . $file
            );

            self::$queuedAssets[$type][$url] = true;
        }
    }

    private static function injectAssets(&$content): void
    {
        if (!self::$queuedAssets || !is_string($content)) {
            return;
        }

        $versionUrl = static function (string $url): string {
            $mtime = @filemtime(Application::getDocumentRoot() . $url);

            return $mtime ? $url . '?v=' . $mtime : $url;
        };

        $css = '';

        foreach (array_keys(self::$queuedAssets['css'] ?? []) as $url) {
            $css .= '<link rel="stylesheet" href="' . $versionUrl($url) . '">' . "\n";
        }

        $js = '';

        foreach (array_keys(self::$queuedAssets['js'] ?? []) as $url) {
            $js .= '<script src="' . $versionUrl($url) . '"></script>' . "\n";
        }

        if ($css !== '' && ($pos = stripos($content, '</head>')) !== false) {
            $content = substr($content, 0, $pos) . $css . substr($content, $pos);
        }

        if ($js !== '' && ($pos = strripos($content, '</body>')) !== false) {
            $content = substr($content, 0, $pos) . $js . substr($content, $pos);
        }
    }
}
