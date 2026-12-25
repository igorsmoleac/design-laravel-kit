<?php

namespace IgorSmoleac\DesignLaravelKit\Tests\Feature;

use IgorSmoleac\DesignLaravelKit\DesignLaravelKitServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class ServiceProviderAssetsPublishTest extends TestCase
{
    private array $publishesBackup;

    private array $publishGroupsBackup;

    protected function getPackageProviders($app): array
    {
        return [DesignLaravelKitServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->publishesBackup = ServiceProvider::$publishes;
        $this->publishGroupsBackup = ServiceProvider::$publishGroups;

        $files = $this->app->make(Filesystem::class);
        $files->deleteDirectory(public_path('assets/design-laravel-kit'));
    }

    protected function tearDown(): void
    {
        ServiceProvider::$publishes = $this->publishesBackup;
        ServiceProvider::$publishGroups = $this->publishGroupsBackup;

        parent::tearDown();
    }

    #[DataProvider('unsafeAssetsPaths')]
    public function test_registering_the_assets_publish_group_refuses_unsafe_assets_path(string $assetsPath, string $reason): void
    {
        config()->set('design-laravel-kit.assets_path', $assetsPath);

        $provider = new DesignLaravelKitServiceProvider($this->app);

        try {
            $provider->boot();
            $this->fail('Expected the unsafe assets_path to be rejected during publishing registration.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Refusing to publish assets', $exception->getMessage());
            $this->assertStringContainsString("value '{$assetsPath}'", $exception->getMessage());
            $this->assertStringContainsString($reason, $exception->getMessage());
            $this->assertStringContainsString('vendor/<package-name>', $exception->getMessage());
        }

        $publishedDestinations = ServiceProvider::pathsToPublish(
            DesignLaravelKitServiceProvider::class,
            'design-laravel-kit-assets',
        );

        $this->assertNotContains(public_path($assetsPath), $publishedDestinations);
    }

    /** @return array<string, array{string, string}> */
    public static function unsafeAssetsPaths(): array
    {
        return [
            'empty' => ['', 'is empty'],
            'unix absolute' => ['/etc/passwd', 'absolute path'],
            'windows absolute' => ['C:\\Windows', 'absolute path'],
            'traversal at start' => ['../vendor/design-laravel-kit', 'contains ".."'],
            'traversal in path' => ['vendor/../etc', 'contains ".."'],
            'unapproved prefix' => ['other/design-laravel-kit', 'must start with "vendor/", "assets/" or "build/"'],
            'vendor root' => ['vendor/', 'must include a package subdirectory'],
        ];
    }

    public function test_assets_publish_group_is_registered_with_the_default_relative_path(): void
    {
        config()->set('design-laravel-kit.assets_path', 'vendor/design-laravel-kit');

        (new DesignLaravelKitServiceProvider($this->app))->boot();

        $publishedDestinations = ServiceProvider::pathsToPublish(
            DesignLaravelKitServiceProvider::class,
            'design-laravel-kit-assets',
        );

        $this->assertNotEmpty($publishedDestinations);
        $this->assertContains(public_path('vendor/design-laravel-kit'), $publishedDestinations);
    }

    public function test_vendor_publish_tag_publishes_to_the_configured_relative_path(): void
    {
        config()->set('design-laravel-kit.assets_path', 'assets/design-laravel-kit');

        (new DesignLaravelKitServiceProvider($this->app))->boot();

        $this->artisan('vendor:publish', ['--tag' => 'design-laravel-kit-assets'])
            ->assertSuccessful();

        $this->assertFileExists(public_path('assets/design-laravel-kit/css/design-laravel-kit.css'));
        $this->assertFileExists(public_path('assets/design-laravel-kit/js/design-laravel-kit.js'));
    }
}
