<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\TextField;
use Bitrix\Main\Entity\DatetimeField;

class SnippetTable extends DataManager
{
    public static function getTableName()
    {
        return 'bv_snippets_ib_snippet';
    }

    public static function getMap()
    {
        return [
            new IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
            ]),

            new StringField('CODE', [
                'required' => true,
                'size' => 100,
            ]),

            new StringField('TEMPLATE_CODE', [
                'size' => 50,
            ]),

            new StringField('NAME', [
                'required' => true,
                'size' => 255,
            ]),

            new IntegerField('SECTION_ID', [
                'default_value' => null,
            ]),

            new IntegerField('SORT', [
                'default_value' => 500,
            ]),

            new IntegerField('ACTIVE', [
                'default_value' => 1,
            ]),

            new IntegerField('SEARCHABLE', [
                'default_value' => 0,
            ]),

            new TextField('SCHEMA_DATA', [
                'required' => true,
            ]),

            new DatetimeField('DATE_MODIFIED'),
        ];
    }
}
