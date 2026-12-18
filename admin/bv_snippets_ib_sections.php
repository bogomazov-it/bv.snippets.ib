<?php

use Bitrix\Main\Loader;
use Bv\Snippets\Ib\SectionManager;
use Bv\Snippets\Ib\SnippetTable;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

if (!Loader::includeModule('bv.snippets.ib')) {
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

global $APPLICATION;

$APPLICATION->SetTitle('Разделы сниппетов (BV Snippets)');

$currentPage = $APPLICATION->GetCurPage();

if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && check_bitrix_sessid()
) {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        try {
            $id = !empty($_POST['ID']) ? (int)$_POST['ID'] : null;

            $savedId = SectionManager::save([
                'NAME' => $_POST['NAME'] ?? '',
                'SORT' => $_POST['SORT'] ?? 500,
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
        SectionManager::delete((int)$_POST['ID']);
        LocalRedirect($currentPage);
    }
}

$hasEdit = isset($_GET['edit']);
$edit = null;

$sections = SectionManager::all();

$snippetCounts = [];
$rs = SnippetTable::getList([
    'select' => ['SECTION_ID'],
    'filter' => ['!SECTION_ID' => null],
]);
while ($row = $rs->fetch()) {
    $sectionId = (int)$row['SECTION_ID'];
    $snippetCounts[$sectionId] = ($snippetCounts[$sectionId] ?? 0) + 1;
}

$sectionNames = [];
foreach ($sections as $section) {
    $sectionNames[(int)$section['ID']] = $section['NAME'];
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';
?>

    <div class="bv-snippets-admin">

        <?php if ($hasEdit): ?>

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

            <form method="post" class="bv-snippets-snippet-form">
                <?=bitrix_sessid_post()?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="ID" value="<?=intval($edit['ID'])?>">

                <div class="bv-snippets-form">
                    <label>
                        <span>Название раздела</span>
                        <input type="text" name="NAME" value="<?=\htmlspecialcharsbx($edit['NAME'])?>" required>
                    </label>

                    <label>
                        <span>Сортировка</span>
                        <input type="number" name="SORT" value="<?=intval($edit['SORT'])?>">
                    </label>
                </div>

                <div class="bv-snippets-form-actions">
                    <button class="adm-btn-save" type="submit" name="action" value="save">Сохранить</button>
                    <?php if (!empty($edit['ID'])): ?>
                        <button class="adm-btn" type="submit" name="action" value="delete" onclick="return confirm('Удалить раздел? Сниппеты останутся, но без раздела.')">Удалить</button>
                    <?php endif; ?>
                </div>
            </form>

        <?php else: ?>

            <div class="adm-toolbar">
                <a class="adm-btn" href="/bitrix/admin/settings.php?lang=<?=LANGUAGE_ID?>&mid=bv.snippets.ib&mid_menu=1">
                    ← К настройкам модуля
                </a>
                <a class="adm-btn" href="<?=\htmlspecialcharsbx($currentPage)?>?edit=0">Добавить раздел</a>
            </div>

            <?php if (empty($sections)): ?>
                <div class="adm-info-message">Разделов пока нет. Нажмите «Добавить раздел», затем выберите раздел в настройках нужных сниппетов.</div>
            <?php else: ?>
                <table class="adm-list-table">
                    <tr class="adm-list-table-header">
                        <td>Сорт.</td>
                        <td>Название</td>
                        <td>Сниппетов</td>
                        <td>Изменён</td>
                        <td></td>
                    </tr>
                    <?php foreach ($sections as $section): ?>
                        <tr>
                            <td><?=intval($section['SORT'])?></td>
                            <td><?=\htmlspecialcharsbx($section['NAME'])?></td>
                            <td><?=intval($snippetCounts[(int)$section['ID']] ?? 0)?></td>
                            <td><?=($section['DATE_MODIFIED'] instanceof \Bitrix\Main\Type\DateTime) ? $section['DATE_MODIFIED']->format('d.m.Y H:i') : '—'?></td>
                            <td><a href="<?=\htmlspecialcharsbx($currentPage)?>?edit=<?=intval($section['ID'])?>">Изменить</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>

        <?php endif; ?>

    </div>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
