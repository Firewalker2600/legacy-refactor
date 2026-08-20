<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

/**
 * Minimal JSON-file reader/writer for the JSON-backed repositories.
 */
final class JsonFile
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function readArray(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $json = file_get_contents($path);
        if ($json === false) {
            return [];
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }

        /** @var list<array<string, mixed>> $data */
        return $data;
    }

    /**
     * @param list<array<string, mixed>> $data
     */
    public static function writeArray(string $path, array $data): void
    {
        $encoded = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($path, $encoded, LOCK_EX);
    }
}
