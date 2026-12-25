<?php

namespace IgorSmoleac\DesignLaravelKit\Tests\Feature;

use IgorSmoleac\DesignLaravelKit\DesignLaravelKitServiceProvider;
use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class LenientUrlRenderingTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [DesignLaravelKitServiceProvider::class];
    }

    #[DataProvider('dangerousUrls')]
    public function test_strict_mode_throws_invalid_argument_for_dangerous_urls(string $url): void
    {
        config(['design-laravel-kit.strict_urls' => true]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Field 'url'");

        ConfigValidator::resolveUrl($url, 'url');
    }

    /** @return array<string, array{string}> */
    public static function dangerousUrls(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'vbscript' => ['vbscript:msgbox(1)'],
            'file' => ['file:///etc/passwd'],
        ];
    }

    public function test_lenient_mode_logs_and_omits_invalid_href_in_link_components(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);
        $this->expectInvalidUrlsLogged();

        $html = (string) $this->blade(<<<'BLADE'
<x-italia::button href="javascript:alert(1)">Button</x-italia::button>
<x-italia::badge href="javascript:alert(1)">Badge</x-italia::badge>
<x-italia::card title="Card" href="vbscript:msgbox(1)">Card text</x-italia::card>
<x-italia::header-nav-item text="Nav" url="file:///etc/passwd" />
<x-italia::header-social-link url="javascript:alert(1)" label="Social" />
<x-italia::footer-legal-link url="vbscript:msgbox(1)" text="Privacy" />
<x-italia::footer-social-link url="file:///etc/passwd" label="Footer social" />
<x-italia::spid-button href="javascript:alert(1)" />
<x-italia::cie-button href="vbscript:msgbox(1)" />
BLADE);

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('vbscript:', $html);
        $this->assertStringNotContainsString('file:///etc/passwd', $html);
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*\shref\s*=/i', $html);
        $this->assertGreaterThanOrEqual(9, substr_count($html, '<a'));
    }

    public function test_lenient_mode_logs_and_omits_invalid_urls_in_optional_link_containers(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);
        $this->expectInvalidUrlsLogged();

        $html = (string) $this->blade(<<<'BLADE'
<x-italia::header-megamenu text="Servizi" url="javascript:alert(1)" />
<x-italia::footer-section title="Servizi" url="vbscript:msgbox(1)" />
<x-italia::header-center title="Comune" url="file:///etc/passwd" search-url="javascript:alert(1)" />
<x-italia::header-slim ente="Comune" ente-url="vbscript:msgbox(1)" login-url="file:///etc/passwd" />
<x-italia::footer title="Comune" url="javascript:alert(1)" />
BLADE);

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('vbscript:', $html);
        $this->assertStringNotContainsString('file:///etc/passwd', $html);
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*\shref\s*=/i', $html);
        $this->assertGreaterThanOrEqual(7, substr_count($html, '<a'));
    }

    public function test_lenient_mode_does_not_restore_invalid_urls_in_composed_header_slots(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);
        $this->expectInvalidUrlsLogged();

        $html = (string) $this->blade(<<<'BLADE'
<x-italia::header>
    <x-slot:slim ente="Comune" ente-url="javascript:alert(1)" login-url="vbscript:msgbox(1)"></x-slot:slim>
    <x-slot:center title="Comune" url="file:///etc/passwd" search-url="javascript:alert(1)"></x-slot:center>
</x-italia::header>
BLADE);

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('vbscript:', $html);
        $this->assertStringNotContainsString('file:///etc/passwd', $html);
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*\shref\s*=/i', $html);
        $this->assertGreaterThanOrEqual(4, substr_count($html, '<a'));
    }

    public function test_lenient_mode_preserves_invalid_url_state_through_layout_composition(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);
        $this->expectInvalidUrlsLogged();

        $html = (string) $this->blade(<<<'BLADE'
<x-italia::layout title="Comune">
    <x-slot:slim ente="Comune" ente-url="javascript:alert(1)" login-url="vbscript:msgbox(1)"></x-slot:slim>
    <x-slot:center title="Comune" url="file:///etc/passwd" search-url="javascript:alert(1)"></x-slot:center>
    <x-slot:footer title="Comune" url="file:///etc/passwd"></x-slot:footer>
</x-italia::layout>
BLADE);

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('vbscript:', $html);
        $this->assertStringNotContainsString('file:///etc/passwd', $html);
        $this->assertStringNotContainsString('href="#"', $html);
    }

    public function test_lenient_mode_omits_an_empty_required_url_instead_of_failing(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);
        $this->expectInvalidUrlsLogged();

        $html = (string) $this->blade('<x-italia::header-nav-item text="Home" url="" />');

        $this->assertStringContainsString('<a', $html);
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*\shref\s*=/i', $html);
    }

    public function test_lenient_mode_omits_invalid_spid_provider_url_without_dropping_the_provider(): void
    {
        config(['design-laravel-kit.strict_urls' => false]);
        $this->expectInvalidUrlsLogged();
        $providers = [['name' => 'Evil IdP', 'url' => 'file:///etc/passwd']];

        $html = (string) $this->blade(
            '<x-italia::spid-button dropdown :providers="$providers" />',
            ['providers' => $providers],
        );

        $this->assertStringNotContainsString('file:///etc/passwd', $html);
        $this->assertStringContainsString('<a class="dropdown-item">Evil IdP</a>', $html);
    }

    private function expectInvalidUrlsLogged(): void
    {
        Log::shouldReceive('warning')->atLeast()->once()->withArgs(
            static fn (string $message): bool => str_contains($message, 'Invalid URL in component field') && str_contains($message, 'is omitted')
        );
    }
}
