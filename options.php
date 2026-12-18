<?php
use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bv\Snippets\Ib\SnippetManager;

$module_id = 'bv.snippets.ib';
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php');

if (!Loader::includeModule($module_id)) {
    return;
}

global $APPLICATION, $USER;
$RIGHT = $APPLICATION->GetGroupRight($module_id);
if ($RIGHT < 'R') {
    $APPLICATION->AuthForm(GetMessage('ACCESS_DENIED'));
}

$request = Application::getInstance()->getContext()->getRequest();

$syncMessage = null;
$syncCopied = [];

if ($request->getQuery('sync') === 'Y' && $RIGHT >= 'W' && check_bitrix_sessid()) {
    $syncCopied = \Bv\Snippets\Ib\Assets::sync();
    $syncMessage = $syncCopied
        ? 'Скопированы файлы: ' . implode(', ', $syncCopied)
        : 'Всё уже актуально, копировать нечего';
}

$aTabs = [
    ['DIV' => 'edit1', 'TAB' => 'Сниппеты', 'ICON' => 'bv_snippets_settings', 'TITLE' => 'Управление сниппетами контентных блоков'],
    ['DIV' => 'edit2', 'TAB' => 'Права доступа', 'ICON' => 'bv_snippets_settings', 'TITLE' => 'Права доступа к модулю'],
];

$tabControl = new \CAdminTabControl('tabControl', $aTabs);

if ($request->isPost() && ($request->getPost('Update') !== null || $request->getPost('Apply') !== null) && $RIGHT >= 'W' && check_bitrix_sessid()) {

    ob_start();
    require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/admin/group_rights.php');
    ob_end_clean();

    $backUrl = $request->getPost('back_url_settings');
    if ($backUrl) {
        LocalRedirect($backUrl);
    } else {
        LocalRedirect($APPLICATION->GetCurPage() . '?mid=' . urlencode($module_id) . '&lang=' . LANGUAGE_ID . '&' . $tabControl->ActiveTabParam());
    }
}

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php');

$snippets = SnippetManager::all();
?>

<form method="POST" action="<?=$APPLICATION->GetCurPage()?>?mid=<?=htmlspecialcharsbx($module_id)?>&lang=<?=LANGUAGE_ID?>">
    <?=bitrix_sessid_post()?>
    <?
    $tabControl->Begin();
    $tabControl->BeginNextTab();
    ?>
    <tr>
        <td colspan="2">
            <?php if ($syncMessage !== null): ?>
                <div class="adm-info-message" style="margin-bottom:12px">
                    <?=\htmlspecialcharsbx($syncMessage)?>
                    <?php if ($syncCopied): ?>
                        <ul style="margin:6px 0 0 16px; list-style:disc">
                            <?php foreach ($syncCopied as $copiedFile): ?>
                                <li><code><?=\htmlspecialcharsbx($copiedFile)?></code></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <h3>Обслуживание</h3>
            <p>
                <a class="adm-btn"
                   href="<?=$APPLICATION->GetCurPage()?>?mid=<?=htmlspecialcharsbx($module_id)?>&lang=<?=LANGUAGE_ID?>&sync=Y&<?=bitrix_sessid_get()?>"
                   onclick="return confirm('Проверить и скопировать файлы модуля (админ-страницы, js/css) в /bitrix/?')">
                    Синхронизировать файлы модуля
                </a>
            </p>
            <p style="color:#666">Проверяет админ-страницы и ассеты (builder.js, admin.js, admin.css), копирует в <code>/bitrix/</code> недостающие и обновлённые. Запускать после деплоя изменений ассетов или новых админ-страниц.</p>

            <h3>Шаблоны и разделы сниппетов:</h3>
            <p>
                <a href="bv_snippets_ib_sections.php?lang=<?=LANGUAGE_ID?>" class="adm-btn">Открыть разделы сниппетов (BV Snippets)</a>
                <a href="bv_snippets_ib_templates.php?lang=<?=LANGUAGE_ID?>" class="adm-btn">Открыть шаблоны сниппетов (BV Snippets)</a>
            </p>

            <p>Управление сниппетами доступно в специализированном разделе админки:</p>
            <p><a href="bv_snippets_ib_snippets.php?lang=<?=LANGUAGE_ID?>" class="adm-btn adm-btn-save">Открыть редактор сниппетов (BV Snippets)</a></p>
            <h3>Существующие сниппеты:</h3>
            <table class="adm-list-table" style="width:100%">
                <tr class="adm-list-table-header">
                    <td>Сорт.</td>
                    <td>Код</td>
                    <td>Название</td>
                    <td>Активен</td>
                    <td></td>
                </tr>
                <?php if (empty($snippets)): ?>
                    <tr><td colspan="5" style="text-align:center">Сниппетов пока нет</td></tr>
                <?php else: ?>
                    <?php foreach ($snippets as $s): ?>
                        <tr>
                            <td><?=intval($s['SORT'])?></td>
                            <td><code><?=htmlspecialcharsbx($s['CODE'])?></code></td>
                            <td><?=htmlspecialcharsbx($s['NAME'])?></td>
                            <td><?=$s['ACTIVE'] ? 'Да' : 'Нет'?></td>
                            <td><a href="bv_snippets_ib_snippets.php?edit=<?=intval($s['ID'])?>&lang=<?=LANGUAGE_ID?>">Изменить</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </td>
    </tr>
    <?
    $tabControl->BeginNextTab();
    require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/admin/group_rights.php');
    $tabControl->Buttons();
    ?>
    <input type="submit" name="Update" value="Сохранить" title="Сохранить и вернуться" <?=$RIGHT < 'W' ? 'disabled' : ''?>>
    <input type="submit" name="Apply" value="Применить" title="Сохранить и остаться здесь" <?=$RIGHT < 'W' ? 'disabled' : ''?>>
    <?$tabControl->End();?>
</form>

<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php');
