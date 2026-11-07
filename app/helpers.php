<?php

use App\Services\SchoolSettingService;

if (! function_exists('school_logo_url')) {
    /**
     * Get the active school logo URL.
     */
    function school_logo_url(): string
    {
        return SchoolSettingService::getLogoUrl();
    }
}

if (! function_exists('school_logo_disk_path')) {
    /**
     * Get the active school logo absolute disk path.
     */
    function school_logo_disk_path(): string
    {
        return SchoolSettingService::getLogoDiskPath();
    }
}

if (! function_exists('school_logo_base64')) {
    /**
     * Get base64 encoded data URI of the school logo (for PDF/print).
     */
    function school_logo_base64(): string
    {
        return SchoolSettingService::getLogoBase64();
    }
}

if (! function_exists('is_custom_school_logo')) {
    /**
     * Determine if a custom school logo is active.
     */
    function is_custom_school_logo(): bool
    {
        return SchoolSettingService::isCustomLogo();
    }
}

