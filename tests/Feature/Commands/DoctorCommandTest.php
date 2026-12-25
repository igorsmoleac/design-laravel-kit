<?php

namespace IgorSmoleac\DesignLaravelKit\Tests\Feature\Commands;

use IgorSmoleac\DesignLaravelKit\DesignLaravelKitServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Orchestra\Testbench\TestCase;

class DoctorCommandTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [DesignLaravelKitServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(Filesystem::class)->deleteDirectory(public_path('vendor/design-laravel-kit'));
    }

    public function test_doctor_command_is_registered(): void
    {
        $this->assertArrayHasKey('design-laravel-kit:doctor', Artisan::all());
    }

    public function test_reports_ok_when_published_assets_are_fresh(): void
    {
        $this->artisan('design-laravel-kit:publish-assets')->assertSuccessful();

        $this->artisan('design-laravel-kit:doctor')
            ->expectsOutput('OK')
            ->assertSuccessful();
    }

    public function test_reports_missing_assets_directory(): void
    {
        $this->artisan('design-laravel-kit:doctor')
            ->expectsOutputToContain('css/design-laravel-kit.css (missing)')
            ->expectsOutputToContain('js/design-laravel-kit.js (missing)')
            ->expectsOutputToContain('svg/sprites.svg (missing)')
            ->expectsOutput('Run: php artisan design-laravel-kit:publish-assets --force')
            ->assertFailed();
    }

    public function test_reports_missing_asset_file(): void
    {
        $this->artisan('design-laravel-kit:publish-assets')->assertSuccessful();

        $this->app->make(Filesystem::class)->delete(public_path('vendor/design-laravel-kit/css/design-laravel-kit.css'));

        $this->artisan('design-laravel-kit:doctor')
            ->expectsOutputToContain('css/design-laravel-kit.css (missing)')
            ->expectsOutput('Run: php artisan design-laravel-kit:publish-assets --force')
            ->assertFailed();
    }

    public function test_reports_outdated_asset_file(): void
    {
        $this->artisan('design-laravel-kit:publish-assets')->assertSuccessful();

        file_put_contents(public_path('vendor/design-laravel-kit/css/design-laravel-kit.css'), 'outdated');

        $this->artisan('design-laravel-kit:doctor')
            ->expectsOutputToContain('css/design-laravel-kit.css (outdated)')
            ->expectsOutput('Run: php artisan design-laravel-kit:publish-assets --force')
            ->assertFailed();
    }
}
