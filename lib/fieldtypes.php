<?php
namespace Bv\Snippets\Ib;

final class FieldTypes
{
    public const TYPES = ['string','text','html','file','image','list','bool','date','time','group'];

    public static function defaults(string $type): array
    {
        return match ($type) {
            'string' => ['placeholder' => ''],
            'text' => ['rows' => 5],
            'html' => ['height' => 240],
            'file', 'image' => ['accept' => ''],
            'list' => ['options' => []],
            'group' => ['multiple' => false, 'fields' => []],
            default => [],
        };
    }
}
