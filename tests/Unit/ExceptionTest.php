<?php

use Mltstephane\LaravelBuffer\Exceptions\ApiException;
use Mltstephane\LaravelBuffer\Exceptions\AuthenticationException;
use Mltstephane\LaravelBuffer\Exceptions\BufferException;
use Mltstephane\LaravelBuffer\Exceptions\BufferNetworkException;
use Mltstephane\LaravelBuffer\Exceptions\GraphQLException;
use Mltstephane\LaravelBuffer\Exceptions\RateLimitExceededException;

it('shares a common base exception', function () {
    expect(new AuthenticationException)->toBeInstanceOf(BufferException::class)
        ->and(new RateLimitExceededException)->toBeInstanceOf(BufferException::class)
        ->and(new ApiException(500))->toBeInstanceOf(BufferException::class)
        ->and(new GraphQLException)->toBeInstanceOf(BufferException::class)
        ->and(new BufferNetworkException)->toBeInstanceOf(BufferException::class);
});

it('carries the http status on api exceptions', function () {
    $exception = new ApiException(503, ['message' => 'down']);

    expect($exception->status)->toBe(503)
        ->and($exception->payload)->toBe(['message' => 'down'])
        ->and($exception->getMessage())->toContain('503');
});

it('exposes the retry-after seconds on rate limit exceptions', function () {
    $exception = new RateLimitExceededException(120);

    expect($exception->retryAfter)->toBe(120)
        ->and($exception->getCode())->toBe(429);

    expect((new RateLimitExceededException)->retryAfter)->toBeNull();
});

it('exposes graphql error messages', function () {
    $exception = new GraphQLException([
        ['message' => 'First error'],
        ['message' => 'Second error'],
        ['extensions' => ['code' => 'X']],
    ]);

    expect($exception->messages())->toBe(['First error', 'Second error', 'Unknown GraphQL error.'])
        ->and($exception->errors)->toHaveCount(3);
});

it('defaults the authentication exception message and code', function () {
    $exception = new AuthenticationException;

    expect($exception->getCode())->toBe(401)
        ->and($exception->getMessage())->toContain('API key');
});
