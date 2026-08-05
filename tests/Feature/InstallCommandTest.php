<?php

use Illuminate\Support\Facades\Artisan;

it('registers the buffer:install command', function () {
    expect(array_key_exists('buffer:install', Artisan::all()))->toBeTrue();
});

it('signs the install command as buffer:install', function () {
    $command = Artisan::all()['buffer:install'];

    expect($command->getName())->toBe('buffer:install')
        ->and($command->getDescription())->toBe('Install laravel-buffer');
});
