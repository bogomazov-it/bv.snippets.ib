<?php
namespace Bv\Snippets\Ib;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;
final class Ajax {
    public static function snippets(): array { Loader::includeModule('iblock'); return SnippetManager::all(); }
    public static function save(array $data): int { return SnippetManager::save($data, !empty($data['ID'])?(int)$data['ID']:null); }
}
