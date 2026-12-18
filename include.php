<?php
use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses('bv.snippets.ib', [
    'Bv\\Snippets\\Ib\\Property' => 'lib/property.php',
    'Bv\\Snippets\\Ib\\SnippetTable' => 'lib/snippettable.php',
    'Bv\\Snippets\\Ib\\SnippetManager' => 'lib/snippetmanager.php',
    'Bv\\Snippets\\Ib\\FieldTypes' => 'lib/fieldtypes.php',
    'Bv\\Snippets\\Ib\\Ajax' => 'lib/ajax.php',
    'Bv\\Snippets\\Ib\\TemplateTable' => 'lib/template.php',
    'Bv\\Snippets\\Ib\\TemplateManager' => 'lib/templatemanager.php',
    'Bv\\Snippets\\Ib\\SectionTable' => 'lib/sectiontable.php',
    'Bv\\Snippets\\Ib\\SectionManager' => 'lib/sectionmanager.php',
    'Bv\\Snippets\\Ib\\Assets' => 'lib/assets.php',
    'Bv\\Snippets\\Ib\\Content' => 'lib/content.php',
    'Bv\\Snippets\\Ib\\ContentTemplateRegistry' => 'lib/contenttemplateregistry.php',
    'Bv\\Snippets\\Ib\\Builder' => 'lib/builder.php',
    'Bv\\Snippets\\Ib\\UserField' => 'lib/userfield.php',
]);

EventManager::getInstance()->registerEventHandlerCompatible(
    'iblock',
    'OnIBlockPropertyBuildList',
    'bv.snippets.ib',
    'Bv\\Snippets\\Ib\\Property',
    'GetUserTypeDescription'
);

EventManager::getInstance()->registerEventHandlerCompatible(
    'main',
    'OnUserTypeBuildList',
    'bv.snippets.ib',
    'Bv\\Snippets\\Ib\\UserField',
    'GetUserTypeDescription'
);

\Bv\Snippets\Ib\Content::registerEventHandler();
