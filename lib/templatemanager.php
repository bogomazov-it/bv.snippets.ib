<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\Application;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;

final class TemplateManager
{

    public static function ensureTable(): void
    {
        static $done = false;

        if ($done) {
            return;
        }
        $done = true;

        Application::getConnection()->queryExecute(
            "CREATE TABLE IF NOT EXISTS bv_snippets_ib_template (
                ID INT NOT NULL AUTO_INCREMENT,
                SNIPPET_CODE VARCHAR(100) NOT NULL,
                NAME VARCHAR(255) NOT NULL,
                SORT INT NOT NULL DEFAULT 500,
                DATA LONGTEXT NOT NULL,
                DATE_MODIFIED DATETIME NULL,
                PRIMARY KEY (ID),
                KEY IX_SNIPPET_CODE (SNIPPET_CODE)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public static function all(): array
    {
        self::ensureTable();

        $rows = TemplateTable::getList([
            'select' => ['ID', 'SNIPPET_CODE', 'NAME', 'SORT', 'DATA', 'DATE_MODIFIED'],
            'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
        ])->fetchAll();

        foreach ($rows as &$row) {
            $row['DATA'] = self::decodeData($row['DATA']);
        }
        unset($row);

        return $rows;
    }

    public static function get(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        self::ensureTable();

        $row = TemplateTable::getById($id)->fetch();
        if (!$row) {
            return null;
        }

        $row['DATA'] = self::decodeData($row['DATA']);

        return $row;
    }

    public static function save(array $data, ?int $id = null): int
    {
        self::ensureTable();

        $name = trim((string)($data['NAME'] ?? ''));
        $snippetCode = strtolower(trim((string)($data['SNIPPET_CODE'] ?? '')));

        if ($name === '') {
            throw new SystemException('Не указано название шаблона');
        }

        if ($snippetCode === '' || !preg_match('/^[a-z][a-z0-9_.]*$/', $snippetCode)) {
            throw new SystemException('Некорректный код сниппета');
        }

        $dataPayload = $data['DATA'] ?? [];
        if (is_string($dataPayload)) {
            $dataPayload = self::decodeData($dataPayload);
        }
        if (!is_array($dataPayload)) {
            $dataPayload = [];
        }

        $payload = [
            'SNIPPET_CODE' => $snippetCode,
            'NAME' => $name,
            'SORT' => (int)($data['SORT'] ?? 500),
            'DATA' => json_encode($dataPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'DATE_MODIFIED' => new DateTime(),
        ];

        if ($id !== null && $id > 0) {
            $result = TemplateTable::update($id, $payload);
            if (!$result->isSuccess()) {
                throw new SystemException(implode("\n", $result->getErrorMessages()));
            }

            return $id;
        }

        $result = TemplateTable::add($payload);
        if (!$result->isSuccess()) {
            throw new SystemException(implode("\n", $result->getErrorMessages()));
        }

        return (int)$result->getId();
    }

    public static function delete(int $id): void
    {
        self::ensureTable();

        if ($id > 0) {
            TemplateTable::delete($id);
        }
    }

    private static function decodeData(?string $data): array
    {
        if (!$data) {
            return [];
        }

        try {
            $decoded = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}
