<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;

final class SectionManager
{

    public static function ensureTable(): void
    {
        static $done = false;

        if ($done) {
            return;
        }
        $done = true;

        SnippetManager::ensureTable();
    }

    public static function all(): array
    {
        self::ensureTable();

        return SectionTable::getList([
            'select' => ['ID', 'NAME', 'SORT', 'DATE_MODIFIED'],
            'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
        ])->fetchAll();
    }

    public static function get(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        self::ensureTable();

        $row = SectionTable::getById($id)->fetch();

        return $row ?: null;
    }

    public static function save(array $data, ?int $id = null): int
    {
        self::ensureTable();

        $name = trim((string)($data['NAME'] ?? ''));

        if ($name === '') {
            throw new SystemException('Не указано название раздела');
        }

        $payload = [
            'NAME' => $name,
            'SORT' => (int)($data['SORT'] ?? 500),
            'DATE_MODIFIED' => new DateTime(),
        ];

        if ($id !== null && $id > 0) {
            $result = SectionTable::update($id, $payload);
            if (!$result->isSuccess()) {
                throw new SystemException(implode("\n", $result->getErrorMessages()));
            }

            return $id;
        }

        $result = SectionTable::add($payload);
        if (!$result->isSuccess()) {
            throw new SystemException(implode("\n", $result->getErrorMessages()));
        }

        return (int)$result->getId();
    }

    public static function delete(int $id): void
    {
        self::ensureTable();

        if ($id <= 0) {
            return;
        }

        $snippets = SnippetTable::getList([
            'select' => ['ID'],
            'filter' => ['=SECTION_ID' => $id],
        ])->fetchAll();

        foreach ($snippets as $snippet) {
            SnippetTable::update((int)$snippet['ID'], ['SECTION_ID' => null]);
        }

        SectionTable::delete($id);
    }
}
