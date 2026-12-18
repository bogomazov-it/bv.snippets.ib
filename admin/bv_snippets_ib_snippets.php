<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;
use Bv\Snippets\Ib\SectionManager;
use Bv\Snippets\Ib\SnippetManager;
use Bv\Snippets\Ib\SnippetTable;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

if (!Loader::includeModule('bv.snippets.ib')) {
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

global $APPLICATION;

$APPLICATION->SetTitle('Сниппеты конструктора блоков (BV Snippets)');

$currentPage = $APPLICATION->GetCurPage();

if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && check_bitrix_sessid()
) {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        try {
            $id = !empty($_POST['ID'])
                    ? (int)$_POST['ID']
                    : null;

            $schema = [];

            if (!empty($_POST['SCHEMA'])) {
                $decodedSchema = json_decode(
                        (string)$_POST['SCHEMA'],
                        true
                );

                if (is_array($decodedSchema)) {
                    $schema = $decodedSchema;
                }
            }

            $existingTemplateCode = '';
            if (!empty($_POST['ID'])) {
                $existingSnippet = SnippetManager::get((int)$_POST['ID']);
                $existingTemplateCode = (string)($existingSnippet['TEMPLATE_CODE'] ?? '');
            }

            $savedId = SnippetManager::save(
                    [
                            'CODE' => $_POST['CODE'] ?? '',
                            'NAME' => $_POST['NAME'] ?? '',
                            'SECTION_ID' => ($_POST['SECTION_ID'] ?? '') !== '' ? (int)$_POST['SECTION_ID'] : null,
                            'SORT' => $_POST['SORT'] ?? 500,
                            'ACTIVE' => $_POST['ACTIVE'] ?? 0,
                            'SEARCHABLE' => $_POST['SEARCHABLE'] ?? 0,
                            'TEMPLATE_CODE' => $existingTemplateCode,
                            'SCHEMA' => $schema,
                    ],
                    $id
            );

            LocalRedirect(
                    $currentPage . '?edit=' . $savedId
            );

        } catch (\Throwable $e) {
            $errorMessage = $e->getMessage();
        }
    }

    if (
            $action === 'delete'
            && !empty($_POST['ID'])
    ) {
        $id = (int)$_POST['ID'];

        if ($id > 0) {
            SnippetTable::delete($id);
        }

        LocalRedirect($currentPage);
    }
}

$hasEdit = isset($_GET['edit']);
$edit = null;

if ($hasEdit) {
    $editId = (int)$_GET['edit'];

    if ($editId > 0) {
        $edit = SnippetManager::get($editId);

        if (!$edit) {
            $edit = [
                    'ID' => 0,
                    'CODE' => '',
                    'NAME' => '',
                    'SECTION_ID' => null,
                    'SORT' => 500,
                    'ACTIVE' => 1,
                    'SEARCHABLE' => 0,
                    'SCHEMA' => [
                            'fields' => [],
                    ],
            ];
        }
    } else {
        $edit = [
                'ID' => 0,
                'CODE' => '',
                'NAME' => '',
                'SECTION_ID' => null,
                'SORT' => 500,
                'ACTIVE' => 1,
                'SEARCHABLE' => 0,
                'SCHEMA' => [
                        'fields' => [],
                ],
        ];
    }
}

$list = SnippetManager::all();
$sections = SectionManager::all();
$sectionNames = [];
foreach ($sections as $section) {
    $sectionNames[(int)$section['ID']] = $section['NAME'];
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

$schemaFields = $edit['SCHEMA']['fields'] ?? [];
$ver = '1.0.11_' . time();
?>

    <link rel="stylesheet" href="/bitrix/js/bv/snippets/ib/admin.css?v=<?=$ver?>">
    <script src="/bitrix/js/bv/snippets/ib/admin.js?v=<?=$ver?>"></script>

    <div class="bv-snippets-admin">

        <?php if ($edit !== null): ?>

            <div class="adm-toolbar">
                <a class="adm-btn" href="/bitrix/admin/settings.php?lang=<?=LANGUAGE_ID?>&mid=bv.snippets.ib&mid_menu=1">
                    ← К настройкам модуля
                </a>
                <a class="adm-btn" href="<?=\htmlspecialcharsbx($currentPage)?>">
                    ← К списку
                </a>
            </div>
            <?php if (!empty($errorMessage)): ?>
                <div class="adm-info-message-wrap">
                    <div class="adm-info-message">
                        <strong>Ошибка сохранения:</strong><br>
                        <?=\htmlspecialcharsbx($errorMessage)?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" id="bv-snippets-snippet-form" class="bv-snippets-snippet-form">
                <?=bitrix_sessid_post()?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="ID" value="<?=intval($edit['ID'])?>">
                <input type="hidden" name="SCHEMA" id="bv-snippets-schema-input" value="">

                <div class="bv-snippets-form">
                    <label>
                        <span>Название</span>
                        <input type="text" name="NAME" value="<?=\htmlspecialcharsbx($edit['NAME'])?>" required>
                    </label>

                    <label>
                        <span>Символьный код</span>
                        <input type="text" name="CODE" value="<?=\htmlspecialcharsbx($edit['CODE'])?>" required pattern="[a-z][a-z0-9_.]*">
                        <small>Например: <code>hero</code>, <code>advantages</code>, <code>text_image</code></small>
                    </label>

                    <label>
                        <span>Раздел</span>
                        <select name="SECTION_ID">
                            <option value="">— не выбран —</option>
                            <?php foreach ($sections as $section): ?>
                                <option value="<?=intval($section['ID'])?>" <?=((int)($edit['SECTION_ID'] ?? 0) === (int)$section['ID']) ? 'selected' : ''?>>
                                    <?=\htmlspecialcharsbx($section['NAME'])?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Группировка сниппетов в конструкторе. Разделы создаются на странице <a href="bv_snippets_ib_sections.php?lang=<?=LANGUAGE_ID?>">«Разделы сниппетов»</a>.</small>
                    </label>

                    <label>
                        <span>Сортировка</span>
                        <input type="number" name="SORT" value="<?=intval($edit['SORT'])?>">
                    </label>

                    <label class="bv-snippets-checkbox">
                        <input type="checkbox" name="ACTIVE" value="1" <?=$edit['ACTIVE'] ? 'checked' : ''?>>
                        <span>Активен</span>
                    </label>

                    <label class="bv-snippets-checkbox">
                        <input type="checkbox" name="SEARCHABLE" value="1" <?=$edit['SEARCHABLE'] ? 'checked' : ''?>>
                        <span>Индексировать содержимое</span>
                    </label>
                </div>

                <h3>Схема полей</h3>
                <div id="bv-snippets-editor-schema"></div>

                <div class="bv-snippets-form-actions">
                    <button class="adm-btn-save" type="submit" name="action" value="save">Сохранить</button>
                    <?php if (!empty($edit['ID'])): ?>
                        <button class="adm-btn" type="submit" name="action" value="delete" onclick="return confirm('Удалить сниппет?')">Удалить</button>
                    <?php endif; ?>
                </div>
            </form>

        <?php else: ?>

            <div class="adm-toolbar">
                <a class="adm-btn" href="/bitrix/admin/settings.php?lang=<?=LANGUAGE_ID?>&mid=bv.snippets.ib&mid_menu=1">
                    ← К настройкам модуля
                </a>
                <a class="adm-btn" href="<?=\htmlspecialcharsbx($currentPage)?>?edit=0">Добавить сниппет</a>
            </div>

            <?php if (!$list): ?>
                <div class="adm-info-message">Сниппетов пока нет. Нажмите «Добавить сниппет».</div>
            <?php else: ?>
                <table class="adm-list-table">
                    <tr class="adm-list-table-header">
                        <td>Сорт.</td>
                        <td>Код</td>
                        <td>Название</td>
                        <td>Раздел</td>
                        <td>Активен</td>
                        <td></td>
                    </tr>
                    <?php foreach ($list as $snippet): ?>
                        <tr>
                            <td><?=intval($snippet['SORT'])?></td>
                            <td><code><?=\htmlspecialcharsbx($snippet['CODE'])?></code></td>
                            <td><?=\htmlspecialcharsbx($snippet['NAME'])?></td>
                            <td><?=\htmlspecialcharsbx($sectionNames[(int)($snippet['SECTION_ID'] ?? 0)] ?? '—')?></td>
                            <td><?=$snippet['ACTIVE'] ? 'Да' : 'Нет'?></td>
                            <td><a href="<?=\htmlspecialcharsbx($currentPage)?>?edit=<?=intval($snippet['ID'])?>">Изменить</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>

        <?php endif; ?>

    </div>

<?php if ($edit !== null): ?>
    <script>
        BX.ready(function () {
            var initialSchema = <?=Json::encode($schemaFields)?>;
            if (window.BvSnippetsSchemaEditor) {
                BvSnippetsSchemaEditor.mount('bv-snippets-editor-schema', initialSchema);
            }

            var form = document.getElementById('bv-snippets-snippet-form');
            if (!form) return;

            form.addEventListener('submit', function (event) {
                var submitter = event.submitter;
                if (submitter && submitter.name === 'action' && submitter.value === 'delete') {
                    return;
                }
                var schemaInput = document.getElementById('bv-snippets-schema-input');
                if (!schemaInput) return;

                var fields = [];
                if (window.BvSnippetsSchemaEditor) {
                    fields = BvSnippetsSchemaEditor.get();
                }
                schemaInput.value = JSON.stringify({ fields: fields });
            });
        });
    </script>
<?php endif; ?>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
