<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\Application;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;

final class SnippetManager
{

    public static function ensureTable(): void
    {
        static $done = false;

        if ($done) {
            return;
        }
        $done = true;

        $connection = Application::getConnection();

        $connection->queryExecute(
            "CREATE TABLE IF NOT EXISTS bv_snippets_ib_snippet (
                ID INT NOT NULL AUTO_INCREMENT,
                CODE VARCHAR(100) NOT NULL,
                NAME VARCHAR(255) NOT NULL,
                SECTION_ID INT NULL DEFAULT NULL,
                SORT INT NOT NULL DEFAULT 500,
                ACTIVE INT NOT NULL DEFAULT 1,
                SEARCHABLE INT NOT NULL DEFAULT 0,
                SCHEMA_DATA TEXT NOT NULL,
                DATE_MODIFIED DATETIME NULL,
                PRIMARY KEY (ID),
                UNIQUE KEY UX_CODE (CODE)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        $connection->queryExecute(
            "CREATE TABLE IF NOT EXISTS bv_snippets_ib_section (
                ID INT NOT NULL AUTO_INCREMENT,
                NAME VARCHAR(255) NOT NULL,
                SORT INT NOT NULL DEFAULT 500,
                DATE_MODIFIED DATETIME NULL,
                PRIMARY KEY (ID)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        try {
            $connection->queryExecute(
                "ALTER TABLE bv_snippets_ib_snippet ADD COLUMN SECTION_ID INT NULL DEFAULT NULL AFTER NAME"
            );
        } catch (\Throwable) {

        }

        try {
            $connection->queryExecute(
                "ALTER TABLE bv_snippets_ib_snippet ADD COLUMN TEMPLATE_CODE VARCHAR(50) NULL DEFAULT NULL AFTER CODE"
            );
        } catch (\Throwable) {

        }
    }

    public static function all(bool $activeOnly = false): array
    {
        self::ensureTable();

        $filter = [];

        if ($activeOnly) {
            $filter['=ACTIVE'] = 1;
        }

        $rows = [];

        $result = SnippetTable::getList([
            'select' => [
                'ID',
                'CODE',
                'TEMPLATE_CODE',
                'NAME',
                'SECTION_ID',
                'SORT',
                'ACTIVE',
                'SEARCHABLE',
                'SCHEMA_DATA',
                'DATE_MODIFIED',
            ],

            'filter' => $filter,

            'order' => [
                'SORT' => 'ASC',
                'ID' => 'ASC',
            ],
        ]);

        while ($row = $result->fetch()) {
            $row['SCHEMA'] = self::decodeSchema(
                $row['SCHEMA_DATA']
            );

            $rows[] = $row;
        }

        return $rows;
    }

    public static function allowed(array $ids): array
    {
        $rows = self::all(true);

        if (!$ids) {
            return $rows;
        }

        $ids = array_map('intval', $ids);

        return array_values(
            array_filter(
                $rows,
                static function (array $row) use ($ids): bool {
                    return in_array(
                        (int)$row['ID'],
                        $ids,
                        true
                    );
                }
            )
        );
    }

    public static function get(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = SnippetTable::getById($id)->fetch();

        if (!$row) {
            return null;
        }

        $row['SCHEMA'] = self::decodeSchema(
            $row['SCHEMA_DATA']
        );

        return $row;
    }

    public static function save(
        array $data,
        ?int $id = null
    ): int {
        $name = trim(
            (string)($data['NAME'] ?? '')
        );

        if ($name === '') {
            throw new SystemException(
                'Не указано название сниппета'
            );
        }

        $code = strtolower(
            trim(
                (string)($data['CODE'] ?? '')
            )
        );

        $code = preg_replace(
            '/[^a-z0-9_.]+/',
            '_',
            $code
        );

        $code = trim(
            $code,
            '_'
        );

        if (
            $code === ''
            || !preg_match(
                '/^[a-z][a-z0-9_.]*$/',
                $code
            )
        ) {
            throw new SystemException(
                'Некорректный символьный код сниппета'
            );
        }

        $fields = [];

        if (
            isset($data['SCHEMA'])
            && is_array($data['SCHEMA'])
            && isset($data['SCHEMA']['fields'])
            && is_array($data['SCHEMA']['fields'])
        ) {
            $fields = $data['SCHEMA']['fields'];
        }

        $schema = [
            'fields' => self::normalizeFields(
                $fields
            ),
        ];

        $schemaData = json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        );

        $templateCode = strtolower(
            trim(
                (string)($data['TEMPLATE_CODE'] ?? '')
            )
        );

        $templateCode = preg_replace(
            '/[^a-z0-9_-]+/',
            '',
            $templateCode
        );

        $payload = [
            'CODE' => $code,

            'TEMPLATE_CODE' => $templateCode !== '' ? $templateCode : null,

            'NAME' => $name,

            'SECTION_ID' => ($data['SECTION_ID'] ?? null) > 0 ? (int)$data['SECTION_ID'] : null,

            'SORT' => (int)(
                $data['SORT'] ?? 500
            ),

            'ACTIVE' => !empty(
            $data['ACTIVE']
            ) ? 1 : 0,

            'SEARCHABLE' => !empty(
            $data['SEARCHABLE']
            ) ? 1 : 0,

            'SCHEMA_DATA' => $schemaData,

            'DATE_MODIFIED' => new DateTime(),
        ];

        if ($id !== null && $id > 0) {
            $result = SnippetTable::update(
                $id,
                $payload
            );

            if (!$result->isSuccess()) {
                throw new SystemException(
                    implode(
                        "\n",
                        $result->getErrorMessages()
                    )
                );
            }

            return $id;
        }

        $result = SnippetTable::add(
            $payload
        );

        if (!$result->isSuccess()) {
            throw new SystemException(
                implode(
                    "\n",
                    $result->getErrorMessages()
                )
            );
        }

        return (int)$result->getId();
    }

    private static function decodeSchema(
        ?string $schema
    ): array {
        if (!$schema) {
            return [
                'fields' => [],
            ];
        }

        try {
            $result = json_decode(
                $schema,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\Throwable $e) {
            return [
                'fields' => [],
            ];
        }

        if (
            !is_array($result)
            || !isset($result['fields'])
            || !is_array($result['fields'])
        ) {
            return [
                'fields' => [],
            ];
        }

        return $result;
    }

    private static function normalizeFields(
        array $fields
    ): array {
        $out = [];

        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }

            $type = (string)(
                $field['type'] ?? 'string'
            );

            if (
                !in_array(
                    $type,
                    FieldTypes::TYPES,
                    true
                )
            ) {
                continue;
            }

            $code = strtolower(
                (string)(
                    $field['code'] ?? ''
                )
            );

            $code = preg_replace(
                '/[^a-z0-9_]+/',
                '_',
                $code
            );

            $code = trim(
                $code,
                '_'
            );

            $name = trim(
                (string)(
                    $field['name'] ?? ''
                )
            );

            if (
                $code === ''
                || $name === ''
            ) {
                continue;
            }

            $settings = array_merge(
                FieldTypes::defaults($type),
                (array)(
                    $field['settings'] ?? []
                )
            );

            $item = [
                'code' => $code,

                'name' => $name,

                'type' => $type,

                'multiple' => !empty(
                $field['multiple']
                ),

                'settings' => $settings,
            ];

            if ($type === 'group') {
                $item['settings']['multiple'] =
                    !empty(
                    $item['settings']['multiple']
                    );

                $item['settings']['fields'] =
                    self::normalizeFields(
                        (array)(
                            $item['settings']['fields']
                            ?? []
                        )
                    );
            }

            if ($type === 'list') {
                $options = [];

                foreach (
                    (array)(
                        $item['settings']['options']
                        ?? []
                    ) as $option
                ) {
                    if (!is_array($option)) {
                        continue;
                    }

                    $options[] = [
                        'value' => (string)(
                            $option['value'] ?? ''
                        ),

                        'label' => (string)(
                            $option['label'] ?? ''
                        ),
                    ];
                }

                $item['settings']['options'] =
                    $options;
            }

            $out[] = $item;
        }

        return $out;
    }
}
