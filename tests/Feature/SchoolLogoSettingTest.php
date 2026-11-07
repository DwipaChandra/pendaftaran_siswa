<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Services\SchoolSettingService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SchoolLogoSettingTest extends TestCase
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

    /**
     * Test public pages render the dynamic school logo.
     */
    public function test_login_and_register_pages_render_dynamic_school_logo(): void
    {
        $responseLogin = $this->get(route('login'));
        $responseLogin->assertOk();
        $responseLogin->assertSee('data-school-logo="true"', false);
        $responseLogin->assertSee(school_logo_url(), false);

        $responseRegister = $this->get(route('register'));
        $responseRegister->assertOk();
        $responseRegister->assertSee('data-school-logo="true"', false);
        $responseRegister->assertSee(school_logo_url(), false);
    }

    /**
     * Test guest cannot access admin logo endpoints.
     */
    public function test_guest_is_unauthorized_for_logo_routes(): void
    {
        $fakeFile = UploadedFile::fake()->create('logo.png', 50, 'image/png');

        $responseUpdate = $this->postJson(route('admin.pengaturan.logo.update'), [
            'logo' => $fakeFile,
        ]);
        $responseUpdate->assertStatus(401);

        $responseReset = $this->postJson(route('admin.pengaturan.logo.reset'));
        $responseReset->assertStatus(401);
    }

    /**
     * Test AdminController logo validation rejects non-images and oversized files.
     */
    public function test_admin_controller_validates_logo_upload(): void
    {
        $controller = new AdminController;

        // 1. Missing file
        $emptyReq = Request::create('/admin/pengaturan/logo', 'POST');
        try {
            $controller->updateSchoolLogo($emptyReq);
            $this->fail('Expected ValidationException was not thrown for missing file.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('logo', $e->errors());
        }

        // 2. Oversized file (> 2MB)
        $oversized = UploadedFile::fake()->create('heavy_logo.png', 3000, 'image/png');
        $oversizedReq = Request::create('/admin/pengaturan/logo', 'POST', [], [], ['logo' => $oversized]);
        try {
            $controller->updateSchoolLogo($oversizedReq);
            $this->fail('Expected ValidationException was not thrown for oversized file.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('logo', $e->errors());
        }

        // 3. Invalid extension
        $badFile = UploadedFile::fake()->create('malicious.php', 10, 'text/x-php');
        $badReq = Request::create('/admin/pengaturan/logo', 'POST', [], [], ['logo' => $badFile]);
        try {
            $controller->updateSchoolLogo($badReq);
            $this->fail('Expected ValidationException was not thrown for invalid extension.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('logo', $e->errors());
        }
    }

    /**
     * Test AdminController successfully updates and resets the school logo.
     */
    public function test_admin_controller_updates_and_resets_logo(): void
    {
        $controller = new AdminController;

        $fakeFile = UploadedFile::fake()->create('valid_logo.png', 80, 'image/png');
        $request = Request::create('/admin/pengaturan/logo', 'POST', [], [], ['logo' => $fakeFile]);

        $response = $controller->updateSchoolLogo($request);
        $this->assertEquals(200, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertTrue($data['is_custom']);
        $this->assertTrue(SchoolSettingService::isCustomLogo());

        // Reset
        $resetReq = Request::create('/admin/pengaturan/logo/reset', 'POST');
        $resetResponse = $controller->resetSchoolLogo($resetReq);
        $this->assertEquals(200, $resetResponse->getStatusCode());

        $resetData = $resetResponse->getData(true);
        $this->assertTrue($resetData['success']);
        $this->assertFalse($resetData['is_custom']);
        $this->assertFalse(SchoolSettingService::isCustomLogo());
    }
}
