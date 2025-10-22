<?php
namespace PAD\Utils;

class Image
{
    public static function sha256_from_path(string $path): ?string
    {
        if (!file_exists($path)) {
            return null;
        }
        return hash_file('sha256', $path);
    }

    public static function exif_from_path(string $path): array
    {
        if (!function_exists('exif_read_data') || !file_exists($path)) {
            return [];
        }
        try {
            $data = @exif_read_data($path, null, true) ?: [];
            // Strip GPS by default, store flag only
            $hasGps = isset($data['GPS']);
            unset($data['GPS']);
            $data['_has_gps'] = $hasGps ? 1 : 0;
            return $data;
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function perceptual_hash_placeholder(string $path): ?string
    {
        // Placeholder: integrate proper pHash later via PHP extension or microservice
        return substr(self::sha256_from_path($path) ?? '', 0, 16);
    }
}
