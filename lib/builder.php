<?php
namespace Bv\Snippets\Ib;

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

final class Builder
{

    public static function render($value, string $name, int $iblockId = 0, array $allowedSnippetIds = []): string
    {
        Loader::includeModule('bv.snippets.ib');
        Loader::includeModule('fileman');

        $snippets = SnippetManager::allowed($allowedSnippetIds);
        $templates = TemplateManager::all();
        $sections = SectionManager::all();

        $contentTemplates = [];

        $contentIblockId = Content::iblockId();
        if ($contentIblockId > 0 && $iblockId === $contentIblockId) {
            foreach (ContentTemplateRegistry::all() as $tpl) {
                foreach ($tpl['SNIPPETS'] as $snippetCode) {
                    $contentTemplates[$snippetCode][] = [
                        'CODE' => $tpl['CODE'],
                        'NAME' => $tpl['NAME'],
                    ];
                }
            }
        }

        $data = is_array($value) ? $value : self::decode($value);
        $id = 'bv_snippets_' . md5($name . uniqid('', true));
        $json = Json::encode($data);
        $ver = '1.0.18_' . time();

        ob_start();
        ?>
        <link rel="stylesheet" href="/bitrix/js/bv/snippets/ib/admin.css?v=<?=$ver?>">
        <script src="/bitrix/js/bv/snippets/ib/builder.js?v=<?=$ver?>"></script>
        <div id="<?=$id?>" class="bv-snippets-builder" data-name="<?=\htmlspecialcharsbx($name)?>">
            <div class="bv-snippets-builder__toolbar">
                <select class="bv-snippets-builder__section" title="Фильтр по разделам"></select>
                <input type="text" class="bv-snippets-builder__search" placeholder="Поиск сниппета...">
                <select class="bv-snippets-builder__snippet"></select>
                <button type="button" class="ui-btn ui-btn-primary bv-snippets-builder__add">+ Добавить блок</button>
                <span class="bv-snippets-builder__counter"></span>
            </div>
            <div class="bv-snippets-builder__list"></div>
            <input type="hidden" name="<?=\htmlspecialcharsbx($name)?>" class="bv-snippets-builder__input" value="<?=\htmlspecialcharsbx($json)?>">
        </div>
        <script>
        BX.ready(function(){
            if (window.BvSnippetsIbBuilder) {
                BvSnippetsIbBuilder.mount('<?=\CUtil::JSEscape($id)?>', <?=\CUtil::PhpToJSObject($snippets)?>, <?=\CUtil::PhpToJSObject($data)?>, <?=\CUtil::PhpToJSObject($templates)?>, <?=\CUtil::PhpToJSObject($sections)?>, <?=\CUtil::PhpToJSObject($contentTemplates)?>);
            }
        });
        </script>
        <?php
        return ob_get_clean();
    }

    public static function decode($value): array
    {
        if (is_array($value)) return $value;
        if (!is_string($value) || $value === '') return [];
        $data = json_decode($value, true);
        if (!is_array($data)) {
            $data = json_decode(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        }
        return is_array($data) ? $data : [];
    }

    public static function normalizeToJson($value): string
    {
        $data = self::decode($value);
        if (empty($data)) {
            return '';
        }
        return Json::encode(array_values($data));
    }
}
