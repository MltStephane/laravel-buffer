<?php

it('publishes sensible default configuration', function () {
    $config = require __DIR__.'/../../config/buffer.php';

    expect($config['api_key'])->toBe('test-api-key')
        ->and($config['base_url'])->toBe('https://api.buffer.com')
        ->and($config['organization_id'])->toBeNull()
        ->and($config['timeout'])->toBe(30)
        ->and($config['connect_timeout'])->toBe(5)
        ->and($config['retry'])->toMatchArray(['times' => 2, 'sleep' => 100])
        ->and($config['throw_on_http_error'])->toBeTrue()
        ->and($config['throw_on_graphql_error'])->toBeTrue()
        ->and($config['headers']['User-Agent'])->toBe('mltstephane/laravel-buffer/1.0');
});

it('reads configuration from environment variables', function () {
    putenv('BUFFER_TIMEOUT=45');
    putenv('BUFFER_RETRY_TIMES=5');
    putenv('BUFFER_THROW_ON_HTTP_ERROR=false');

    try {
        $config = require __DIR__.'/../../config/buffer.php';

        expect($config['timeout'])->toBe(45)
            ->and($config['retry']['times'])->toBe(5)
            ->and($config['throw_on_http_error'])->toBeFalse();
    } finally {
        putenv('BUFFER_TIMEOUT');
        putenv('BUFFER_RETRY_TIMES');
        putenv('BUFFER_THROW_ON_HTTP_ERROR');
    }
});

it('resolves the api key from the application config', function () {
    config(['buffer.api_key' => 'app-configured-key']);

    expect(config('buffer.api_key'))->toBe('app-configured-key');
});
