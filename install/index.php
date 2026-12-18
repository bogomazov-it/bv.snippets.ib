<?php

use Bitrix\Main\Loader;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\EventManager;

class bv_snippets_ib extends CModule
{
    public $MODULE_ID = 'bv.snippets.ib';
    public $MODULE_VERSION = '1.1.0';
    public $MODULE_VERSION_DATE = '2026-10-28 12:00:00';
    public $MODULE_NAME = 'Конструктор контентных блоков (BV Snippets)';
    public $MODULE_DESCRIPTION = 'Составной тип свойства инфоблоков с настраиваемыми сниппетами и визуальным редактором.';

    public function DoInstall()
    {
        global $APPLICATION;

        if (!Loader::includeModule('iblock')) {
            $APPLICATION->ThrowException('Требуется модуль iblock');
            return false;
        }

        $this->InstallDB();
        $this->InstallFiles();

        ModuleManager::registerModule($this->MODULE_ID);

        return true;
    }

    public function DoUninstall()
    {
        $this->UnInstallFiles();
        $this->UnInstallDB();

        ModuleManager::unRegisterModule($this->MODULE_ID);

        return true;
    }

    public function InstallDB()
    {
        $connection = \Bitrix\Main\Application::getConnection();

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

        $connection->queryExecute(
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

        $eventManager = EventManager::getInstance();
        $eventManager->registerEventHandlerCompatible(
            'iblock',
            'OnIBlockPropertyBuildList',
            $this->MODULE_ID,
            'Bv\\Snippets\\Ib\\Property',
            'GetUserTypeDescription'
        );

        $eventManager->registerEventHandlerCompatible(
            'main',
            'OnUserTypeBuildList',
            $this->MODULE_ID,
            'Bv\\Snippets\\Ib\\UserField',
            'GetUserTypeDescription'
        );

        $eventManager->registerEventHandlerCompatible(
            'main',
            'OnEndBufferContent',
            $this->MODULE_ID,
            'Bv\\Snippets\\Ib\\Content',
            'replaceMarkers'
        );

        foreach (
            [
                __DIR__ . '/../lib/fieldtypes.php',
                __DIR__ . '/../lib/snippettable.php',
                __DIR__ . '/../lib/snippetmanager.php',
                __DIR__ . '/../lib/property.php',
                __DIR__ . '/../lib/contenttemplateregistry.php',
                __DIR__ . '/../lib/content.php',
            ] as $libFile
        ) {
            require_once $libFile;
        }

        \Bv\Snippets\Ib\Content::ensureInfoblock();
    }

    public function UnInstallDB()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->unRegisterEventHandler(
            'iblock',
            'OnIBlockPropertyBuildList',
            $this->MODULE_ID,
            'Bv\\Snippets\\Ib\\Property',
            'GetUserTypeDescription'
        );

        $eventManager->unRegisterEventHandler(
            'main',
            'OnUserTypeBuildList',
            $this->MODULE_ID,
            'Bv\\Snippets\\Ib\\UserField',
            'GetUserTypeDescription'
        );

        $eventManager->unRegisterEventHandler(
            'main',
            'OnEndBufferContent',
            $this->MODULE_ID,
            'Bv\\Snippets\\Ib\\Content',
            'replaceMarkers'
        );

        \Bitrix\Main\Application::getConnection()
            ->queryExecute('DROP TABLE IF EXISTS bv_snippets_ib_snippet');

        \Bitrix\Main\Application::getConnection()
            ->queryExecute('DROP TABLE IF EXISTS bv_snippets_ib_section');

        \Bitrix\Main\Application::getConnection()
            ->queryExecute('DROP TABLE IF EXISTS bv_snippets_ib_template');
    }

    public function InstallFiles()
    {
        CopyDirFiles(
            __DIR__ . '/../admin',
            $_SERVER['DOCUMENT_ROOT'] . '/bitrix/admin',
            true,
            true
        );

        CopyDirFiles(
            __DIR__ . '/../assets/js',
            $_SERVER['DOCUMENT_ROOT'] . '/bitrix/js/bv/snippets/ib',
            true,
            true
        );

        CopyDirFiles(
            __DIR__ . '/../assets/css',
            $_SERVER['DOCUMENT_ROOT'] . '/bitrix/js/bv/snippets/ib',
            true,
            true
        );

        require_once __DIR__ . '/../lib/contenttemplateregistry.php';

        CopyDirFiles(
            __DIR__ . '/../' . \Bv\Snippets\Ib\ContentTemplateRegistry::DIR_NAME,
            $_SERVER['DOCUMENT_ROOT'] . \Bv\Snippets\Ib\ContentTemplateRegistry::TARGET_DIR,
            true,
            false
        );

        return true;
    }

    public function UnInstallFiles()
    {
        DeleteDirFilesEx('/bitrix/admin/bv_snippets_ib_snippets.php');
        DeleteDirFilesEx('/bitrix/js/bv/snippets/ib');

        return true;
    }
}
