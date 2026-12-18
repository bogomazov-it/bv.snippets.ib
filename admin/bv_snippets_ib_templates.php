<?php

use Bitrix\Main\Loader;
use Bv\Snippets\Ib\TemplateManager;
use Bv\Snippets\Ib\SnippetManager;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

if (!Loader::includeModule('bv.snippets.ib')) {
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

global $APPLICATION;

$APPLICATION->SetTitle('Шаблоны сниппетов (BV Snippets)');

$currentPage = $APPLICATION->GetCurPage();

if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && check_bitrix_sessid()
) {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        try {
            $id = !empty($_POST['ID']) ? (int)$_POST['ID'] : null;

            $blocks = json_decode((string)($_POST['TEMPLATE_DATA'] ?? '[]'), true);
            $block = is_array($blocks) ? ($blocks[0] ?? null) : null;

            $savedId = TemplateManager::save([
                'NAME' => $_POST['NAME'] ?? '',
                'SNIPPET_CODE' => $block['snippet_code'] ?? ($_POST['SNIPPET_CODE'] ?? ''),
                'SORT' => $_POST['SORT'] ?? 500,
                'DATA' => $block['data'] ?? [],
            ], $id);

            LocalRedirect($currentPage . '?edit=' . $savedId);

        } catch (\Throwable $e) {
            $errorMessage = $e->getMessage();
        }
    }

    if (
            $action === 'delete'
            && !empty($_POST['ID'])
    ) {
        TemplateManager::delete((int)$_POST['ID']);
        LocalRedirect($currentPage);
    }
}

$hasEdit = isset($_GET['edit']);
$edit = null;

$snippets = SnippetManager::all();
$templates = TemplateManager::all();

if ($hasEdit) {
    $editId = (int)$_GET['edit'];
    $edit = $editId > 0 ? TemplateManager::get($editId) : null;

    if (!$edit) {
        $edit = [
                'ID' => 0,
                'SNIPPET_CODE' => '',
                'NAME' => '',
                'SORT' => 500,
                'DATA' => [],
        ];
    }
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

$ver = '1.0.1_' . time();
?>
    <link rel="stylesheet" href="/bitrix/js/bv/snippets/ib/admin.css?v=<?=$ver?>">
    <script src="/bitrix/js/bv/snippets/ib/builder.js?v=<?=$ver?>"></script>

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

            <form method="post" id="bv-snippets-template-form" class="bv-snippets-snippet-form">
                <?=bitrix_sessid_post()?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="ID" value="<?=intval($edit['ID'])?>">

                <div class="bv-snippets-form">
                    <label>
                        <span>Название шаблона</span>
                        <input type="text" name="NAME" id="bv-snippets-template-name" value="<?=\htmlspecialcharsbx($edit['NAME'])?>" required>
                    </label>

                    <label>
                        <span>Сниппет</span>
                        <select name="SNIPPET_CODE" id="bv-snippets-template-snippet" required>
                            <option value="">— Выберите сниппет —</option>
                            <?php foreach ($snippets as $snippet): ?>
                                <option value="<?=\htmlspecialcharsbx($snippet['CODE'])?>" <?=$edit['SNIPPET_CODE'] === $snippet['CODE'] ? 'selected' : ''?>>
                                    <?=\htmlspecialcharsbx($snippet['NAME'])?> [<?=\htmlspecialcharsbx($snippet['CODE'])?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Заполните поля блока данными шаблона. Смена сниппета сбрасывает заполнение.</small>
                    </label>

                    <label>
                        <span>Сортировка</span>
                        <input type="number" name="SORT" value="<?=intval($edit['SORT'])?>">
                    </label>
                </div>

                <h3>Данные блока</h3>
                <?php

                $builderInitial = [
                        [
                                'snippet_code' => (string)$edit['SNIPPET_CODE'],
                                'data' => is_array($edit['DATA']) ? $edit['DATA'] : [],
                        ],
                ];
                ?>
                <div id="bv-snippets-template-builder" class="bv-snippets-builder bv-snippets-template-editor">
                    <div class="bv-snippets-builder__toolbar" hidden>
                        <select class="bv-snippets-builder__snippet"></select>
                        <button type="button" class="bv-snippets-builder__add">Добавить блок</button>
                        <span class="bv-snippets-builder__counter"></span>
                    </div>
                    <div class="bv-snippets-builder__list"></div>
                    <input type="hidden" name="TEMPLATE_DATA" class="bv-snippets-builder__input" value="[]">
                </div>

                <div class="bv-snippets-form-actions">
                    <button class="adm-btn-save" type="submit" name="action" value="save">Сохранить</button>
                    <?php if (!empty($edit['ID'])): ?>
                        <button class="adm-btn" type="submit" name="action" value="delete" onclick="return confirm('Удалить шаблон?')">Удалить</button>
                    <?php endif; ?>
                </div>
            </form>

            <script>
            BX.ready(function () {
                var snippets = <?=\CUtil::PhpToJSObject($snippets)?>;
                var allTemplates = <?=\CUtil::PhpToJSObject($templates)?>;
                var container = document.getElementById('bv-snippets-template-builder');
                var snippetSelect = document.getElementById('bv-snippets-template-snippet');
                var skeleton = container.innerHTML;
                var currentSnippet = container.dataset.snippet || '';

                function mountBuilder(snippetCode, data) {
                    currentSnippet = snippetCode;
                    container.innerHTML = skeleton;
                    if (window.BvSnippetsIbBuilder) {
                        BvSnippetsIbBuilder.mount(
                                'bv-snippets-template-builder',
                                snippets,
                                [{snippet_code: snippetCode, data: data || {}}],
                                allTemplates
                        );
                    }
                }

                <?php if ($edit['SNIPPET_CODE'] !== ''): ?>
                mountBuilder('<?=\CUtil::JSEscape($edit['SNIPPET_CODE'])?>', <?=\CUtil::PhpToJSObject(is_array($edit['DATA']) ? $edit['DATA'] : [])?>);
                <?php endif; ?>

                snippetSelect.addEventListener('change', function () {
                    if (this.value) {
                        mountBuilder(this.value, {});
                    }
                });

                var form = document.getElementById('bv-snippets-template-form');
                form.addEventListener('submit', function (event) {
                    if (event.submitter && event.submitter.name === 'action' && event.submitter.value === 'delete') {
                        return;
                    }
                    if (!snippetSelect.value) {
                        event.preventDefault();
                        alert('Выберите сниппет');
                        return;
                    }
                    try {
                        var blocks = JSON.parse(container.querySelector('.bv-snippets-builder__input').value || '[]');
                        if (blocks[0] && blocks[0].snippet_code) {
                            snippetSelect.value = blocks[0].snippet_code;
                        }
                    } catch (e) {}
                });
            });
            </script>

        <?php else: ?>

            <div class="adm-toolbar">
                <a class="adm-btn" href="/bitrix/admin/settings.php?lang=<?=LANGUAGE_ID?>&mid=bv.snippets.ib&mid_menu=1">
                    ← К настройкам модуля
                </a>
                <a class="adm-btn" href="<?=\htmlspecialcharsbx($currentPage)?>?edit=0">Добавить шаблон</a>
            </div>

            <?php if (empty($templates)): ?>
                <div class="adm-info-message">Шаблонов пока нет. Нажмите «Добавить шаблон», выберите сниппет, заполните поля и сохраните.</div>
            <?php else: ?>
                <table class="adm-list-table">
                    <tr class="adm-list-table-header">
                        <td>Сорт.</td>
                        <td>Название</td>
                        <td>Сниппет</td>
                        <td>Изменён</td>
                        <td></td>
                    </tr>
                    <?php foreach ($templates as $template): ?>
                        <tr>
                            <td><?=intval($template['SORT'])?></td>
                            <td><?=\htmlspecialcharsbx($template['NAME'])?></td>
                            <td><code><?=\htmlspecialcharsbx($template['SNIPPET_CODE'])?></code></td>
                            <td><?=($template['DATE_MODIFIED'] instanceof \Bitrix\Main\Type\DateTime) ? $template['DATE_MODIFIED']->format('d.m.Y H:i') : '—'?></td>
                            <td><a href="<?=\htmlspecialcharsbx($currentPage)?>?edit=<?=intval($template['ID'])?>">Изменить</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>

        <?php endif; ?>

    </div>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
