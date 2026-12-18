<?php
if (!check_bitrix_sessid()) {
    return;
}
echo CAdminMessage::ShowNote('Модуль bv.snippets.ib успешно установлен');
?>
<form action="<?=htmlspecialcharsbx($APPLICATION->GetCurPage())?>">
    <input type="hidden" name="lang" value="<?=LANGUAGE_ID?>">
    <input type="submit" class="adm-btn-save" value="<?=htmlspecialcharsbx(GetMessage('MOD_BACK'))?>">
</form>
