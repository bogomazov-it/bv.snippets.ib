<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

header('Content-Type: application/json; charset=utf-8');

global $USER;

if (!Loader::includeModule('bv.snippets.ib') || (!$USER->IsAdmin() && !$USER->CanDoOperation('iblock_edit'))) {
    echo Json::encode(['error' => 'Access denied']);
    exit;
}

if (!empty($_FILES['file'])) {
    $fileData = $_FILES['file'];

    if ($fileData['error'] !== UPLOAD_ERR_OK) {
        echo Json::encode(['error' => 'Upload error code: ' . $fileData['error']]);
        exit;
    }

    $fileArray = [
        'name' => $fileData['name'],
        'size' => $fileData['size'],
        'tmp_name' => $fileData['tmp_name'],
        'type' => $fileData['type'],
        'MODULE_ID' => 'bv.snippets.ib',
    ];

    $fileId = \CFile::SaveFile($fileArray, 'bv_snippets_ib');
    if ($fileId) {
        $filePath = \CFile::GetPath($fileId);
        echo Json::encode([
            'success' => true,
            'path' => $filePath,
            'id' => $fileId,
        ]);
        exit;
    } else {
        echo Json::encode(['error' => 'CFile::SaveFile failed']);
        exit;
    }
}

echo Json::encode(['error' => 'No file uploaded']);
