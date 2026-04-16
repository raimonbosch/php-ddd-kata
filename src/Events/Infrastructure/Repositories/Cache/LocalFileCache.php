<?php

namespace App\Events\Infrastructure\Repositories\Cache;

use App\Events\Domain\Repositories\CacheRepository;

class LocalFileCache implements CacheRepository {
    const BASE_CACHE = '/var/www/html/public/cache';

    public function get(string $key): array {
        $file = $this->getFolder($this->storageKey($key));
        if (!file_exists($file) || !is_readable($file)) {
            return [];
        }

        $data = json_decode(file_get_contents($file), true);
        if (!$data) {
            return [];
        }

        return $data;
    }

    public function put(string $key, array $value): void {
        $json = json_encode($value, JSON_PRETTY_PRINT);
        if (!$json) {
            return;
        }

        file_put_contents(
            $this->getFolder($this->storageKey($key)),
            $json
        );
    }

    private function storageKey(string $key): string
    {
        return md5($key);
    }

    private function getFolder(string $sid)
    {
        $folder1 = substr($sid, 0, 2);
        $folder2 = substr($sid, 2, 2);
        $fileName = substr($sid, 4);

        $baseFolder = self::BASE_CACHE . "/$folder1/$folder2/";
        if (!is_dir($baseFolder)) {
            mkdir($baseFolder, 0755, true);
        }

        return $baseFolder . $fileName;
    }
}