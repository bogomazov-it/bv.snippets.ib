<?php
namespace Bv\Snippets\Ib;

use Bitrix\Main\Web\Json;

final class UserField
{
    public const USER_TYPE_ID = 'bv_snippets_ib';

    public static function GetUserTypeDescription(): array
    {
        return [
            'USER_TYPE_ID' => self::USER_TYPE_ID,
            'CLASS_NAME' => self::class,
            'DESCRIPTION' => 'Конструктор контентных блоков (BV Snippets)',
            'BASE_TYPE' => 'string',
            'EDIT_CALLBACK' => [self::class, 'GetPublicEditHTML'],
            'VIEW_CALLBACK' => [self::class, 'GetPublicViewHTML'],
        ];
    }

    public static function GetDBColumnType($arUserField): string
    {
        $helper = \Bitrix\Main\Application::getConnection()->getSqlHelper();
        return $helper->getColumnTypeByField(new \Bitrix\Main\ORM\Fields\TextField('x'));
    }

    public static function PrepareSettings($arUserField): array
    {
        $settings = is_array($arUserField) ? ($arUserField['SETTINGS'] ?? []) : [];
        if (is_string($settings)) {
            $settings = unserialize($settings, ['allowed_classes' => false]);
        }
        $settings = is_array($settings) ? $settings : [];
        return ['SNIPPETS' => array_values(array_filter(array_map('intval', (array)($settings['SNIPPETS'] ?? []))))];
    }

    public static function GetSettingsHTML($arUserField, $arHtmlControl, $bVarsFromForm = false): string
    {
        $settings = self::PrepareSettings(is_array($arUserField) ? $arUserField : []);
        $items = SnippetManager::all();
        $name = $arHtmlControl['NAME'] . '[SNIPPETS][]';
        ob_start();
        ?>
        <tr>
            <td width="40%">Доступные сниппеты:</td>
            <td>
                <select name="<?=\htmlspecialcharsbx($name)?>" multiple size="10" style="min-width:520px">
                    <?php foreach ($items as $item): ?>
                        <option value="<?=$item['ID']?>" <?=in_array((int)$item['ID'], $settings['SNIPPETS'], true) ? 'selected' : ''?>>
                            <?=\htmlspecialcharsbx($item['NAME'])?> [<?=\htmlspecialcharsbx($item['CODE'])?>]
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="adm-info-message" style="margin-top:8px">Если ничего не выбрать, доступны все активные сниппеты.</div>
            </td>
        </tr>
        <?php
        return ob_get_clean();
    }

    public static function GetEditFormHTML($arUserField, $arHtmlControl, $bVarsFromForm = false): string
    {

        return Builder::render(
            $arHtmlControl['VALUE'] ?? '',
            (string)$arHtmlControl['NAME'],
            self::iblockId($arUserField),
            self::allowedSnippets($arUserField)
        );
    }

    public static function GetEditFormHTMLMulty($arUserField, $arHtmlControl, $bVarsFromForm = false): string
    {
        $data = [];
        foreach ((array)($arHtmlControl['VALUE'] ?? []) as $row) {
            $data = array_merge($data, Builder::decode($row));
        }

        return Builder::render(
            $data,
            self::formName($arUserField, (string)$arHtmlControl['NAME']) . '[0]',
            self::iblockId($arUserField),
            self::allowedSnippets($arUserField)
        );
    }

    public static function OnBeforeSave($arUserField, $value, $userId = false)
    {
        return Builder::normalizeToJson($value);
    }

    public static function GetAdminListViewHTML($arUserField, $arHtmlControl): string
    {
        $count = count(self::mergedData($arHtmlControl['VALUE'] ?? ''));
        return '<span>Блоков: ' . $count . '</span>';
    }

    public static function GetPublicViewHTML($arUserField, $arHtmlControl): string
    {
        return self::GetAdminListViewHTML($arUserField, $arHtmlControl);
    }

    public static function GetPublicEditHTML($arUserField, $arHtmlControl): string
    {
        $value = $arHtmlControl['VALUE'] ?? ($arUserField['VALUE'] ?? '');

        if (($arUserField['MULTIPLE'] ?? 'N') === 'Y') {
            $data = [];
            foreach ((array)$value as $row) {
                $data = array_merge($data, Builder::decode($row));
            }
            $value = $data;
        }

        return Builder::render(
            $value,
            self::formName($arUserField, (string)($arHtmlControl['NAME'] ?? ($arUserField['FIELD_NAME'] ?? ''))),
            self::iblockId($arUserField),
            self::allowedSnippets($arUserField)
        );
    }

    private static function iblockId($arUserField): int
    {
        $entityId = is_array($arUserField) ? (string)($arUserField['ENTITY_ID'] ?? '') : '';
        if (preg_match('/^IBLOCK_(\d+)_SECTION$/', $entityId, $matches)) {
            return (int)$matches[1];
        }
        return 0;
    }

    private static function allowedSnippets($arUserField): array
    {
        return self::PrepareSettings($arUserField)['SNIPPETS'];
    }

    private static function formName($arUserField, string $name): string
    {
        $name = rtrim($name, '[]');
        if ($name === '') {
            $name = is_array($arUserField) ? (string)($arUserField['FIELD_NAME'] ?? '') : '';
        }
        return $name;
    }

    private static function mergedData($value): array
    {
        $data = [];
        foreach ((array)$value as $row) {
            $data = array_merge($data, Builder::decode($row));
        }
        return $data;
    }
}
