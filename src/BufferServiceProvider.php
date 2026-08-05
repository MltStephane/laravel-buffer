<?php

namespace Mltstephane\LaravelBuffer;

use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class BufferServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider.
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-buffer')
            ->hasConfigFile('buffer')
            ->hasMigration('create_buffer_posts_table')
            ->hasMigration('create_buffer_publications_table')
            ->hasMigration('add_publication_id_to_buffer_posts_table')
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->endWith(function (InstallCommand $command): void {
                        $command->info('Add your Buffer API key to config/buffer.php (BUFFER_API_KEY).');
                    });
            });
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(BufferClient::class, fn (): BufferClient => new BufferClient);

        $this->app->singleton(Buffer::class, fn ($app): Buffer => new Buffer($app->make(BufferClient::class)));

        $this->app->alias(Buffer::class, 'laravel-buffer');
    }
}
