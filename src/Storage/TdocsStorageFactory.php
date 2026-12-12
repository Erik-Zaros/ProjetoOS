<?php

declare(strict_types=1);

namespace App\Storage;

final class TdocsStorageFactory
{
    public static function criar(): TdocsStorageInterface
    {
        $driver = strtolower(trim((string) ($_ENV['TDOCS_STORAGE_DRIVER'] ?? 'local')));

        if ($driver === 's3') {
            return new S3TdocsStorage();
        }

        return new LocalTdocsStorage();
    }
}
