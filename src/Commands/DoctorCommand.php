<?php

namespace IgorSmoleac\DesignLaravelKit\Commands;

use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class DoctorCommand extends Command
{
    protected $signature = 'design-laravel-kit:doctor';

    protected $description = 'Check that published assets match the package distribution';

    public function __construct(protected Filesystem $files)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $assetsPath = config('design-laravel-kit.assets_path', 'vendor/design-laravel-kit');
        ConfigValidator::assertSafeAssetsPath($assetsPath);

        $source = __DIR__ . '/../../resources/dist';

        if (! $this->files->isDirectory($source)) {
            $this->error('Assets not built. Run: npm install && npm run build');

            return Command::FAILURE;
        }

        $destination = public_path($assetsPath);
        $destinationExists = $this->files->isDirectory($destination);
        $differences = [];

        foreach ($this->files->allFiles($source) as $file) {
            $relativePath = str_replace('\\', '/', $file->getRelativePathname());
            $publishedFile = $destination . '/' . $relativePath;

            if (! $destinationExists || ! $this->files->exists($publishedFile)) {
                $differences[] = $relativePath . ' (missing)';

                continue;
            }

            $sourceHash = hash_file('sha256', $file->getPathname());
            $publishedHash = hash_file('sha256', $publishedFile);

            if ($sourceHash === false || $publishedHash === false || $sourceHash !== $publishedHash) {
                $differences[] = $relativePath . ' (outdated)';
            }
        }

        if ($differences === []) {
            $this->info('OK');

            return Command::SUCCESS;
        }

        $this->error('Published assets are missing or outdated:');

        foreach ($differences as $difference) {
            $this->line(' - ' . $difference);
        }

        $this->line('Run: php artisan design-laravel-kit:publish-assets --force');

        return Command::FAILURE;
    }
}
