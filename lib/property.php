<?php
namespace Bv\Snippets\Ib;

use Bitrix\Main\Web\Json;

final class Property
{
    public static function GetUserTypeDescription(): array
    {
        return [
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'BV_SNIPPETS_IB',
            'DESCRIPTION' => 'Конструктор контентных блоков (BV Snippets)',
            'GetPropertyFieldHtml' => [self::class, 'GetPropertyFieldHtml'],
            'GetPropertyFieldHtmlMulty' => [self::class, 'GetPropertyFieldHtmlMulty'],
            'GetSettingsHTML' => [self::class, 'GetSettingsHTML'],
            'PrepareSettings' => [self::class, 'PrepareSettings'],
            'GetDBColumnType' => [self::class, 'GetDBColumnType'],
            'ConvertToDB' => [self::class, 'ConvertToDB'],
            'ConvertFromDB' => [self::class, 'ConvertFromDB'],
            'GetAdminListViewHTML' => [self::class, 'GetAdminListViewHTML'],
        ];
    }

    public static function GetDBColumnType($property): string
    {
        $helper = \Bitrix\Main\Application::getConnection()->getSqlHelper();
        return $helper->getColumnTypeByField(new \Bitrix\Main\ORM\Fields\TextField('x'));
    }

    public static function PrepareSettings($property): array
    {
        $settings = $property['USER_TYPE_SETTINGS'] ?? [];
        if (is_string($settings)) {
            $settings = unserialize($settings, ['allowed_classes' => false]);
        }
        $settings = is_array($settings) ? $settings : [];
        return ['SNIPPETS' => array_values(array_filter(array_map('intval', (array)($settings['SNIPPETS'] ?? []))))];
    }

    public static function GetSettingsHTML($property, $strHTMLControlName, &$arPropertyFields): string
    {
        $settings = self::PrepareSettings($property);
        $items = SnippetManager::all();
        $name = $strHTMLControlName['NAME'] . '[SNIPPETS][]';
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

    public static function GetPropertyFieldHtml($property, $value, $strHTMLControlName): string
    {
        $val = $value['VALUE'] ?? '';
        $fieldName = $strHTMLControlName['VALUE'] ?? '';

        if ($fieldName !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $postVal = self::getValueFromPost($fieldName);
            if ($postVal !== null) {
                $val = $postVal;
            }
        }

        return self::renderFieldHtml($property, $val, $fieldName);
    }

    public static function GetPropertyFieldHtmlMulty($property, $values, $strHTMLControlName): string
    {
        $data = [];
        $fieldName = $strHTMLControlName['VALUE'] ?? '';

        if ($fieldName !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $postVal = self::getValueFromPost($fieldName);
            if ($postVal !== null) {
                $data = self::decode($postVal);
            }
        }

        if (empty($data)) {
            foreach ((array)$values as $value) {
                $decoded = self::decode($value['VALUE'] ?? '');
                $data = array_merge($data, $decoded);
            }
        }

        return self::renderFieldHtml($property, $data, $fieldName);
    }

    private static function getValueFromPost(string $fieldName)
    {
        if (preg_match_all('/([^\[\]]+)/', $fieldName, $matches)) {
            $keys = $matches[0];
            $curr = $_POST;
            foreach ($keys as $key) {
                if (is_array($curr) && array_key_exists($key, $curr)) {
                    $curr = $curr[$key];
                } else {
                    return null;
                }
            }
            return $curr;
        }
        return null;
    }

    private static function renderFieldHtml(array $property, $value, string $name): string
    {
        $settings = self::PrepareSettings($property);

        return Builder::render(
            $value,
            $name,
            (int)($property['IBLOCK_ID'] ?? 0),
            $settings['SNIPPETS']
        );
    }

    public static function ConvertToDB($property, $value): array
    {
        if (!isset($value['VALUE'])) {
            return $value;
        }

        $rawVal = $value['VALUE'];
        if (is_array($rawVal)) {
            $decoded = $rawVal;
        } else {
            $rawValStr = trim((string)$rawVal);
            if ($rawValStr === '') {
                $value['VALUE'] = '[]';
                return $value;
            }
            $decoded = json_decode($rawValStr, true);
            if (!is_array($decoded)) {
                $decoded = json_decode(html_entity_decode($rawValStr, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            }
        }

        if (!is_array($decoded)) {
            return $value;
        }

        $value['VALUE'] = Json::encode(array_values($decoded));
        return $value;
    }

    public static function ConvertFromDB($property, $value): array
    {
        return $value;
    }

    public static function GetAdminListViewHTML($property, $value, $strHTMLControlName): string
    {
        $data = self::decode($value['VALUE'] ?? '');
        return '<span title="'.\htmlspecialcharsbx(Json::encode($data)).'">Блоков: '.count($data).'</span>';
    }

    public static function getBlocks($value, bool $groupBySnippet = false): array
    {
        if (is_array($value)) {
            if (isset($value['VALUE'])) {
                $value = $value['VALUE'];
            } elseif (isset($value['~VALUE'])) {
                $value = $value['~VALUE'];
            }
        }

        if (!isset($blocks)) {
            if (!is_string($value) || $value === '') {
                return [];
            }
            $blocks = json_decode($value, true);
            if (!is_array($blocks)) {
                $blocks = json_decode(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            }
            if (!is_array($blocks)) {
                return [];
            }
        }

        if ($groupBySnippet) {
            $grouped = [];
            foreach ($blocks as $block) {
                if (!is_array($block)) {
                    continue;
                }

                if (!empty($block['hidden'])) {
                    continue;
                }
                $code = $block['snippet_code'] ?? 'unknown';
                $grouped[$code][] = $block['data'] ?? [];
            }
            foreach ($grouped as $code => $items) {
                if (count($items) === 1) {
                    $grouped[$code] = $items[0];
                }
            }
            return $grouped;
        }

        return $blocks;
    }

    private static function decode($value): array
    {
        if (is_array($value)) return $value;
        if (!is_string($value) || $value === '') return [];
        $data = json_decode($value, true);
        if (!is_array($data)) {
            $data = json_decode(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        }
        return is_array($data) ? $data : [];
    }
}
