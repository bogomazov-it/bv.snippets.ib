<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\Application;

final class Assets
{

    private const MAP = [
        ['admin', '/bitrix/admin'],
        ['assets/js', '/bitrix/js/bv/snippets/ib'],
        ['assets/css', '/bitrix/js/bv/snippets/ib'],
    ];

    public static function sync(): array
    {
        $copied = [];

        $infoblock = Content::ensureInfoblock();
        foreach ($infoblock as $item) {
            $copied[] = 'создано: ' . $item;
        }

        $moduleDir = dirname(__DIR__);

        foreach (self::MAP as [$fromDir, $toPath]) {
            $fromFull = $moduleDir . '/' . $fromDir;
            $toFull = Application::getDocumentRoot() . $toPath;

            foreach (glob($fromFull . '/*') ?: [] as $srcFile) {
                if (!is_file($srcFile)) {
                    continue;
                }

                if ($fromDir === 'admin' && basename($srcFile) === 'menu.php') {
                    continue;
                }

                $dstFile = $toFull . '/' . basename($srcFile);

                if (is_file($dstFile) && md5_file($srcFile) === md5_file($dstFile)) {
                    continue;
                }

                if (!@copy($srcFile, $dstFile)) {
                    continue;
                }
                @chmod($dstFile, 0644);

                $copied[] = ltrim($toPath, '/') . '/' . basename($srcFile);
            }
        }

        self::copyContentBlocks($moduleDir . '/' . ContentTemplateRegistry::DIR_NAME, $copied);

        return $copied;
    }

    private static function copyContentBlocks(string $fromFull, array &$copied): void
    {
        if (!is_dir($fromFull)) {
            return;
        }

        $toFull = ContentTemplateRegistry::baseDir();
        $toPrefix = ltrim(
            str_replace(Application::getDocumentRoot(), '', $toFull),
            '/'
        );

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($fromFull, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $relative = substr($item->getPathname(), strlen($fromFull) + 1);
            $dst = $toFull . '/' . $relative;

            if ($item->isDir()) {
                if (!is_dir($dst)) {
                    @mkdir($dst, 0755, true);
                }
                continue;
            }

            if (is_file($dst)) {
                continue;
            }

            $dstDir = dirname($dst);

            if (!is_dir($dstDir)) {
                @mkdir($dstDir, 0755, true);
            }

            if (!@copy($item->getPathname(), $dst)) {
                continue;
            }
            @chmod($dst, 0644);

            $copied[] = $toPrefix . '/' . $relative;
        }
    }
}
