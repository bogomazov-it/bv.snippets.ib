<?php

namespace Bv\Snippets\Ib;

use Bitrix\Main\Application;

final class ContentTemplateRegistry
{
    public const DIR_NAME = 'content_blocks';

    public const TARGET_DIR = '/local/templates/.default/' . self::DIR_NAME;

    private static ?array $templates = null;

    public static function baseDir(): string
    {
        $dir = Application::getDocumentRoot() . self::TARGET_DIR;

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public static function moduleDir(): string
    {
        return dirname(__DIR__) . '/' . self::DIR_NAME;
    }

    public static function all(): array
    {
        if (self::$templates !== null) {
            return self::$templates;
        }

        self::$templates = [];

        $dir = self::baseDir();

        foreach (scandir($dir) ?: [] as $code) {
            if ($code === '.' || $code === '..') {
                continue;
            }

            $render = $dir . '/' . $code . '/render.php';
            if (!is_file($render)) {
                continue;
            }

            $manifest = [];
            $manifestFile = $dir . '/' . $code . '/manifest.php';
            if (is_file($manifestFile)) {
                $loaded = include $manifestFile;
                if (is_array($loaded)) {
                    $manifest = $loaded;
                }
            }

            self::$templates[$code] = [
                'CODE' => $code,
                'NAME' => (string)($manifest['name'] ?? $code),
                'SNIPPETS' => array_values((array)($manifest['snippets'] ?? [])),
            ];
        }

        ksort(self::$templates);

        return self::$templates;
    }

    public static function forSnippet(string $snippetCode): array
    {
        $snippetCode = strtolower(trim($snippetCode));
        $result = [];

        foreach (self::all() as $code => $template) {
            if (in_array($snippetCode, $template['SNIPPETS'], true)) {
                $result[$code] = $template;
            }
        }

        return $result;
    }

    public static function exists(string $code): bool
    {
        return isset(self::all()[$code]);
    }

    public static function dir(string $code): string
    {
        return self::baseDir() . '/' . $code;
    }
}
