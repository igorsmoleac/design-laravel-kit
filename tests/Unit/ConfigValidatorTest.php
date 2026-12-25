<?php

namespace IgorSmoleac\DesignLaravelKit\Tests\Unit;

use IgorSmoleac\DesignLaravelKit\DesignLaravelKitServiceProvider;
use IgorSmoleac\DesignLaravelKit\DTO\CenterConfig;
use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use IgorSmoleac\DesignLaravelKit\DTO\FooterConfig;
use IgorSmoleac\DesignLaravelKit\DTO\NavItemConfig;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class ConfigValidatorTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [DesignLaravelKitServiceProvider::class];
    }

    #[DataProvider('validUrlExamples')]
    public function test_assert_url_accepts_supported_link_forms(string $url): void
    {
        ConfigValidator::assertUrl($url, 'url');

        $this->assertSame($url, ConfigValidator::requiredUrl(['url' => $url], 'url'));
    }

    /** @return array<string, array{string}> */
    public static function validUrlExamples(): array
    {
        return [
            'https' => ['https://example.com'],
            'http' => ['http://example.com'],
            'uppercase scheme' => ['HTTPS://EXAMPLE.COM'],
            'non-ascii path' => ['https://www.comune.it/città'],
            'query string' => ['https://example.com/path?q=1&x=2'],
            'email' => ['mailto:info@example.it'],
            'telephone' => ['tel:+3906000000'],
            'empty anchor' => ['#'],
            'anchor' => ['#servizi'],
            'hyphenated anchor' => ['#main-content'],
            'root path' => ['/'],
            'root-relative path' => ['/servizi'],
            'root-relative path with query' => ['/it/servizi?x=1'],
            'relative path' => ['servizi'],
            'current-directory path' => ['./servizi'],
            'parent-directory path' => ['../servizi'],
            'html path' => ['servizi.html'],
        ];
    }

    #[DataProvider('invalidUrlExamples')]
    public function test_assert_url_rejects_unsupported_link_forms(string $url): void
    {
        try {
            ConfigValidator::assertUrl($url, 'url');
            $this->fail('Expected an invalid argument for the URL.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString("Field 'url'", $exception->getMessage());
            $this->assertStringContainsString("value '{$url}'", $exception->getMessage());
            $this->assertStringContainsString('Allowed: http(s), mailto:, tel:, #fragment, root-relative, relative path.', $exception->getMessage());
        }
    }

    /** @return array<string, array{string}> */
    public static function invalidUrlExamples(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'uppercase javascript' => ['JavaScript:alert(1)'],
            'leading spaces' => ['  javascript:alert(1)'],
            'leading tabs' => ["\tjavascript:alert(1)"],
            'html data URI' => ['data:text/html,<script>'],
            'vbscript' => ['vbscript:msgbox(1)'],
            'file' => ['file:///etc/passwd'],
            'ftp' => ['ftp://example.com'],
            'empty' => [''],
            'plain text' => ['not a url'],
        ];
    }

    public function test_assert_url_truncates_long_values_in_error_messages(): void
    {
        $url = 'javascript:' . str_repeat('a', 90);

        try {
            ConfigValidator::assertUrl($url, 'url');
            $this->fail('Expected an invalid argument for the URL.');
        } catch (InvalidArgumentException $exception) {
            preg_match("/value '([^']+)'/", $exception->getMessage(), $matches);

            $this->assertLessThan(strlen($url), strlen($matches[1]));
            $this->assertLessThanOrEqual(80, strlen($matches[1]));
            $this->assertStringStartsWith('javascript:', $matches[1]);
            $this->assertStringEndsWith('...', $matches[1]);
            $this->assertStringNotContainsString($url, $exception->getMessage());
        }
    }

    public function test_required_url_rejects_null_as_a_missing_required_field(): void
    {
        $this->assertInvalidArgument(fn () => ConfigValidator::requiredUrl(['url' => null], 'url'), 'url');
    }

    public function test_logo_url_accepts_svg_image_data_uri(): void
    {
        $logo = 'data:image/svg+xml;base64,PHN2Zy8+';

        $this->assertSame($logo, ConfigValidator::logoUrl($logo, 'logo'));
    }

    public function test_logo_url_accepts_png_image_data_uri(): void
    {
        $logo = 'data:image/png;base64,iVBORw0KGgo=';

        $this->assertSame($logo, ConfigValidator::logoUrl($logo, 'logo'));
    }

    public function test_logo_url_rejects_text_data_uri(): void
    {
        $this->assertInvalidArgument(
            fn () => ConfigValidator::logoUrl('data:text/html;base64,PGgxPg==', 'logo'),
            'logo',
        );
    }

    public function test_logo_url_rejects_application_data_uri(): void
    {
        $this->assertInvalidArgument(
            fn () => ConfigValidator::logoUrl('data:application/json;base64,e30=', 'logo'),
            'logo',
        );
    }

    public function test_logo_url_accepts_http_and_root_relative_urls(): void
    {
        $this->assertSame('https://example.com/logo.svg', ConfigValidator::logoUrl('https://example.com/logo.svg', 'logo'));
        $this->assertSame('/images/logo.svg', ConfigValidator::logoUrl('/images/logo.svg', 'logo'));
    }

    public function test_logo_url_rejects_javascript_scheme(): void
    {
        $this->assertInvalidArgument(
            fn () => ConfigValidator::logoUrl('javascript:alert(1)', 'logo'),
            'logo',
        );
    }

    public function test_empty_optional_logo_values_are_preserved(): void
    {
        $center = CenterConfig::fromArray(['title' => 'Comune', 'logo' => '']);
        $footer = FooterConfig::fromArray(['title' => 'Comune', 'logo' => '']);

        $this->assertSame('', $center->logo);
        $this->assertSame('', $footer->logo);
    }

    public function test_center_and_footer_configs_accept_image_data_uri_logos(): void
    {
        $logo = 'data:image/svg+xml;base64,PHN2Zy8+';
        $center = CenterConfig::fromArray(['title' => 'Comune', 'logo' => $logo]);
        $footer = FooterConfig::fromArray(['title' => 'Comune', 'logo' => $logo]);

        $this->assertSame($logo, $center->logo);
        $this->assertSame($logo, $footer->logo);
    }

    public function test_regular_url_fields_still_reject_image_data_uri(): void
    {
        $dataUri = 'data:image/svg+xml;base64,PHN2Zy8+';

        $this->assertInvalidArgument(
            fn () => CenterConfig::fromArray(['title' => 'Comune', 'url' => $dataUri]),
            'url',
        );
        $this->assertInvalidArgument(
            fn () => NavItemConfig::fromArray(['text' => 'Logo', 'url' => $dataUri]),
            'url',
        );
    }

    public function test_lenient_mode_resolves_invalid_urls_to_null_and_logs_a_warning(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);
        Log::shouldReceive('warning')->atLeast()->once()->withArgs(
            static fn (string $message): bool => str_contains($message, 'Invalid URL in component field') && str_contains($message, 'is omitted')
        );

        $this->assertNull(ConfigValidator::optionalUrl(['url' => 'javascript:alert(1)'], 'url'));
        $this->assertNull(ConfigValidator::requiredUrl(['url' => 'not a url'], 'url'));
        $this->assertNull(ConfigValidator::logoUrl('javascript:alert(1)', 'logo'));
    }

    public function test_lenient_mode_does_not_throw_in_assert_url(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);

        ConfigValidator::assertUrl('javascript:alert(1)', 'url');

        $this->assertTrue(true);
    }

    public function test_strict_mode_still_throws_for_invalid_url(): void
    {
        config(['design-laravel-kit.strict_urls' => true]);

        $this->assertInvalidArgument(
            fn () => ConfigValidator::optionalUrl(['url' => 'javascript:alert(1)'], 'url'),
            'url',
        );
    }

    #[DataProvider('safeAssetsPaths')]
    public function test_assert_safe_assets_path_accepts_publishable_relative_paths(string $assetsPath): void
    {
        ConfigValidator::assertSafeAssetsPath($assetsPath);

        $this->assertTrue(true);
    }

    /** @return array<string, array{string}> */
    public static function safeAssetsPaths(): array
    {
        return [
            'default vendor path' => ['vendor/design-laravel-kit'],
            'assets prefix' => ['assets/design-laravel-kit'],
            'build prefix' => ['build/design-laravel-kit'],
            'nested package path' => ['vendor/design-laravel-kit/sub'],
            'repeated separators' => ['vendor//design-laravel-kit'],
            'leading dot segment' => ['./vendor/design-laravel-kit'],
        ];
    }

    #[DataProvider('unsafeAssetsPaths')]
    public function test_assert_safe_assets_path_rejects_unsafe_paths(string $assetsPath, string $reason): void
    {
        try {
            ConfigValidator::assertSafeAssetsPath($assetsPath);
            $this->fail('Expected the unsafe assets_path to be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Refusing to publish assets', $exception->getMessage());
            $this->assertStringContainsString("value '{$assetsPath}'", $exception->getMessage());
            $this->assertStringContainsString($reason, $exception->getMessage());
            $this->assertStringContainsString('vendor/<package-name>', $exception->getMessage());
        }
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

    public function test_assert_safe_assets_path_treats_null_as_empty(): void
    {
        try {
            ConfigValidator::assertSafeAssetsPath(null);
            $this->fail('Expected a null assets_path to be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('assets_path is empty', $exception->getMessage());
        }
    }

    private function assertInvalidArgument(callable $operation, string $field): void
    {
        try {
            $operation();
            $this->fail("Expected an invalid argument for field '{$field}'.");
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString($field, $exception->getMessage());
        }
    }
}
