<?php

namespace App\Services;

use App\Models\SchoolSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SchoolSettingService
{
    public const LOGO_SETTING_KEY = 'school_logo';

    public const DEFAULT_LOGO_REL_PATH = 'assets/img/alogo.png';

    /**
     * Get the current school logo public URL.
     */
    public static function getLogoUrl(): string
    {
        $cached = Cache::get('school_logo_url');
        if ($cached !== null && is_string($cached) && ! empty($cached)) {
            return $cached;
        }

        $logoPath = self::getSetting(self::LOGO_SETTING_KEY);
        $url = null;

        if ($logoPath && is_string($logoPath)) {
            $rel = ltrim($logoPath, '/\\');
            if (Storage::disk('public')->exists($rel)) {
                $diskPath = Storage::disk('public')->path($rel);
                $version = file_exists($diskPath) ? (filemtime($diskPath) ?: time()) : time();
                $url = Storage::disk('public')->url($rel).'?v='.$version;
            } else {
                $diskPath = storage_path('app/public/'.$rel);
                if (file_exists($diskPath)) {
                    $version = filemtime($diskPath) ?: time();
                    $url = asset('storage/'.$rel).'?v='.$version;
                } else {
                    $pubPath = public_path('storage/'.$rel);
                    if (file_exists($pubPath)) {
                        $version = filemtime($pubPath) ?: time();
                        $url = asset('storage/'.$rel).'?v='.$version;
                    }
                }
            }
        }

        if (! $url) {
            $url = asset(self::DEFAULT_LOGO_REL_PATH);
        }

        Cache::forever('school_logo_url', $url);

        return $url;
    }

    /**
     * Get absolute disk path of the active logo.
     */
    public static function getLogoDiskPath(): string
    {
        $logoPath = self::getSetting(self::LOGO_SETTING_KEY);
        if ($logoPath && is_string($logoPath)) {
            $rel = ltrim($logoPath, '/\\');
            if (Storage::disk('public')->exists($rel)) {
                return Storage::disk('public')->path($rel);
            }
            $diskPath = storage_path('app/public/'.$rel);
            if (file_exists($diskPath)) {
                return $diskPath;
            }
            $publicDiskPath = public_path('storage/'.$rel);
            if (file_exists($publicDiskPath)) {
                return $publicDiskPath;
            }
        }

        return public_path(self::DEFAULT_LOGO_REL_PATH);
    }

    /**
     * Get base64 encoded data URI of the active logo (for print / PDF cards).
     */
    public static function getLogoBase64(): string
    {
        $diskPath = self::getLogoDiskPath();

        if (! file_exists($diskPath)) {
            return asset(self::DEFAULT_LOGO_REL_PATH);
        }

        $extension = strtolower(pathinfo($diskPath, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => (function_exists('mime_content_type') ? @mime_content_type($diskPath) : null) ?: 'image/png',
        };

        $data = @file_get_contents($diskPath);
        if ($data === false) {
            return asset(self::DEFAULT_LOGO_REL_PATH);
        }

        return 'data:'.$mime.';base64,'.base64_encode($data);
    }

    /**
     * Check if current logo is a custom uploaded logo.
     */
    public static function isCustomLogo(): bool
    {
        $logoPath = self::getSetting(self::LOGO_SETTING_KEY);
        if (! $logoPath || ! is_string($logoPath)) {
            return false;
        }

        $rel = ltrim($logoPath, '/\\');
        if (Storage::disk('public')->exists($rel)) {
            return true;
        }

        $diskPath = storage_path('app/public/'.$rel);
        if (file_exists($diskPath)) {
            return true;
        }

        $pubPath = public_path('storage/'.$rel);

        return file_exists($pubPath);
    }

    /**
     * Save and activate an uploaded school logo.
     *
     * @return array{success: bool, url: string, is_custom: bool, message: string}
     */
    public static function updateLogo(UploadedFile $file): array
    {
        self::cleanCustomLogoFiles();

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
        $cleanName = 'school_logo_'.time().'_'.Str::random(6).'.'.$ext;

        if (! Storage::disk('public')->exists('branding')) {
            Storage::disk('public')->makeDirectory('branding');
        }

        $file->storeAs('branding', $cleanName, 'public');

        $storedRelPath = 'branding/'.$cleanName;

        self::setSetting(self::LOGO_SETTING_KEY, $storedRelPath);

        self::clearCache();

        $url = self::getLogoUrl();

        return [
            'success' => true,
            'url' => $url,
            'is_custom' => true,
            'message' => 'Logo sekolah berhasil diperbarui.',
        ];
    }

    /**
     * Reset school logo to default system logo.
     *
     * @return array{success: bool, url: string, is_custom: bool, message: string}
     */
    public static function resetLogo(): array
    {
        self::cleanCustomLogoFiles();

        self::setSetting(self::LOGO_SETTING_KEY, null);

        self::clearCache();

        return [
            'success' => true,
            'url' => self::getLogoUrl(),
            'is_custom' => false,
            'message' => 'Logo sekolah berhasil dikembalikan ke logo default.',
        ];
    }

    /**
     * Delete previous custom logo files from storage.
     */
    public static function cleanCustomLogoFiles(): void
    {
        try {
            $current = self::getSetting(self::LOGO_SETTING_KEY);
            if ($current && Storage::disk('public')->exists($current)) {
                Storage::disk('public')->delete($current);
            }

            if (Storage::disk('public')->exists('branding')) {
                $files = Storage::disk('public')->files('branding');
                foreach ($files as $filePath) {
                    if (str_contains(basename($filePath), 'school_logo_')) {
                        Storage::disk('public')->delete($filePath);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore deletion errors
        }
    }

    /**
     * Get a setting value (JSON file -> DB fallback).
     */
    public static function getSetting(string $key, mixed $default = null): mixed
    {
        $jsonPath = storage_path('app/school_settings.json');
        if (file_exists($jsonPath)) {
            try {
                $json = json_decode((string) file_get_contents($jsonPath), true);
                if (is_array($json) && array_key_exists($key, $json)) {
                    return $json[$key];
                }
            } catch (\Throwable $e) {
            }
        }

        if (app()->runningUnitTests() && config('database.default') === 'mysql') {
            return $default;
        }

        try {
            if (Schema::hasTable('school_settings')) {
                $record = SchoolSetting::where('key', $key)->first();
                if ($record) {
                    return $record->value;
                }
            }
        } catch (\Throwable $e) {
        }

        return $default;
    }

    /**
     * Save a setting value (JSON file + DB table).
     */
    public static function setSetting(string $key, mixed $value): void
    {
        try {
            $jsonPath = storage_path('app/school_settings.json');
            $data = [];
            if (file_exists($jsonPath)) {
                $decoded = json_decode((string) file_get_contents($jsonPath), true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
            $data[$key] = $value;
            File::put($jsonPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $e) {
        }

        if (app()->runningUnitTests() && config('database.default') === 'mysql') {
            return;
        }

        try {
            if (Schema::hasTable('school_settings')) {
                SchoolSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value !== null ? (string) $value : null]
                );
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Clear logo-related caches.
     */
    public static function clearCache(): void
    {
        Cache::forget('school_logo_url');
        Cache::forget('school_logo_data');
    }
}
