<?php

namespace Tests\Unit;

use App\Services\SchoolSettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolSettingServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        SchoolSettingService::resetLogo();
    }

    protected function tearDown(): void
    {
        SchoolSettingService::resetLogo();
        parent::tearDown();
    }

    public function test_default_logo_fallback_and_helpers(): void
    {
        $this->assertFalse(SchoolSettingService::isCustomLogo());
        $this->assertFalse(is_custom_school_logo());

        $defaultUrl = asset(SchoolSettingService::DEFAULT_LOGO_REL_PATH);
        $this->assertSame($defaultUrl, SchoolSettingService::getLogoUrl());
        $this->assertSame($defaultUrl, school_logo_url());

        $diskPath = SchoolSettingService::getLogoDiskPath();
        $this->assertFileExists($diskPath);
        $this->assertStringContainsString('alogo.png', $diskPath);

        $base64 = SchoolSettingService::getLogoBase64();
        $this->assertStringStartsWith('data:image/', $base64);
        $this->assertSame($base64, school_logo_base64());
    }

    public function test_update_logo_stores_file_and_updates_url(): void
    {
        $fakeFile = UploadedFile::fake()->create('my_school_logo.png', 100, 'image/png');

        $result = SchoolSettingService::updateLogo($fakeFile);

        $this->assertTrue($result['success']);
        $this->assertTrue($result['is_custom']);
        $this->assertTrue(SchoolSettingService::isCustomLogo());
        $this->assertTrue(is_custom_school_logo());

        $url = SchoolSettingService::getLogoUrl();
        $this->assertStringContainsString('storage/branding/school_logo_', $url);
        $this->assertStringContainsString('?v=', $url);

        // Verify file stored on public disk
        $files = Storage::disk('public')->files('branding');
        $this->assertNotEmpty($files);
    }

    public function test_reset_logo_reverts_to_default_and_cleans_storage(): void
    {
        $fakeFile = UploadedFile::fake()->create('temp_logo.png', 50, 'image/png');
        SchoolSettingService::updateLogo($fakeFile);
        $this->assertTrue(SchoolSettingService::isCustomLogo());

        $result = SchoolSettingService::resetLogo();

        $this->assertTrue($result['success']);
        $this->assertFalse($result['is_custom']);
        $this->assertFalse(SchoolSettingService::isCustomLogo());
        $this->assertSame(asset(SchoolSettingService::DEFAULT_LOGO_REL_PATH), SchoolSettingService::getLogoUrl());

        // Verify storage cleaned
        $files = Storage::disk('public')->files('branding');
        $this->assertEmpty($files);
    }
}
