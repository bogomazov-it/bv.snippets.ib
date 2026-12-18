<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\TextField;
use Bitrix\Main\Entity\DatetimeField;

class TemplateTable extends DataManager
{
    public static function getTableName()
    {
        return 'bv_snippets_ib_template';
    }

    public static function getMap()
    {
        return [
            new IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
            ]),

            new StringField('SNIPPET_CODE', [
                'required' => true,
                'size' => 100,
            ]),

            new StringField('NAME', [
                'required' => true,
                'size' => 255,
            ]),

            new IntegerField('SORT', [
                'default_value' => 500,
            ]),

            new TextField('DATA', [
                'required' => true,
            ]),

            new DatetimeField('DATE_MODIFIED'),
        ];
    }
}
