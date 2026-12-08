<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mltstephane\LaravelBuffer\BufferClient;
use Mltstephane\LaravelBuffer\Exceptions\ApiException;
use Mltstephane\LaravelBuffer\Exceptions\AuthenticationException;
use Mltstephane\LaravelBuffer\Exceptions\BufferNetworkException;
use Mltstephane\LaravelBuffer\Exceptions\GraphQLException;
use Mltstephane\LaravelBuffer\Exceptions\RateLimitExceededException;

it('sends a POST with authorization header and JSON body and returns data', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('account'), 200),
    ]);

    $query = <<<'GRAPHQL'
        query {
            account { id email }
        }
        GRAPHQL;

    $data = (new BufferClient('secret-key'))->query($query, ['foo' => 'bar']);

    expect($data)->toHaveKey('account');

    Http::assertSent(function (Request $request) use ($query) {
        expect($request->url())->toBe('https://api.buffer.com')
            ->and($request->method())->toBe('POST')
            ->and($request->hasHeader('Authorization', 'Bearer secret-key'))->toBeTrue()
            ->and($request->hasHeader('Content-Type', 'application/json'))->toBeTrue()
            ->and($request->hasHeader('User-Agent', 'mltstephane/laravel-buffer/1.0'))->toBeTrue()
            ->and($request->data())->toMatchArray([
                'query' => $query,
                'variables' => ['foo' => 'bar'],
            ]);

        return true;
    });
});

it('sends the variables of a query without variables as a JSON object, which the API requires', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('account'), 200),
    ]);

    (new BufferClient('secret-key'))->query('query { account { id } }');

    Http::assertSent(function (Request $request) {
        expect(json_decode($request->body()))->toHaveProperty('variables')
            ->and(json_decode($request->body())->variables)->toBeObject();

        return true;
    });
});

it('uses the configured api key by default and supports mutate', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('delete_post'), 200),
    ]);

    $data = (new BufferClient)->mutate('mutation { deletePost(input: { id: "post_1" }) { ... on DeletePostSuccess { id } } }');

    expect($data['deletePost']['id'])->toBe('post_new');

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-api-key'));
});

it('throws AuthenticationException on 401 without retrying', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('graphql_error'), 401),
    ]);

    (new BufferClient)->query('query { account { id } }');
})->throws(AuthenticationException::class);

it('does not retry non-429 4xx responses', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('server_error'), 400),
    ]);

    try {
        (new BufferClient)->query('query { account { id } }');
    } catch (ApiException) {
        // expected
    }

    Http::assertSentCount(1);
});

it('throws RateLimitExceededException with retry-after seconds on 429', function () {
    config(['buffer.retry.times' => 0]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('rate_limited'), 429, ['Retry-After' => '60']),
    ]);

    try {
        (new BufferClient)->query('query { account { id } }');
        $this->fail('Expected RateLimitExceededException.');
    } catch (RateLimitExceededException $exception) {
        expect($exception->retryAfter)->toBe(60);
    }
});

it('retries a 429 response and succeeds on the next attempt', function () {
    config(['buffer.retry.times' => 2]);

    Http::fake([
        'api.buffer.com*' => Http::sequence()
            ->push(fixture('rate_limited'), 429, ['Retry-After' => '0'])
            ->push(fixture('account'), 200),
    ]);

    $data = (new BufferClient)->query('query { account { id } }');

    expect($data)->toHaveKey('account');

    Http::assertSentCount(2);
});

it('throws RateLimitExceededException when all retries are exhausted', function () {
    config(['buffer.retry.times' => 2]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('rate_limited'), 429, ['Retry-After' => '0']),
    ]);

    (new BufferClient)->query('query { account { id } }');
})->throws(RateLimitExceededException::class);

it('throws ApiException with status on other HTTP errors', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('server_error'), 500),
    ]);

    try {
        (new BufferClient)->query('query { account { id } }');
        $this->fail('Expected ApiException.');
    } catch (ApiException $exception) {
        expect($exception->status)->toBe(500)
            ->and($exception->payload)->toMatchArray(['message' => 'Internal server error']);
    }
});

it('wraps transport failures in BufferNetworkException', function () {
    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    (new BufferClient)->query('query { account { id } }');
})->throws(BufferNetworkException::class, 'Connection refused');

it('throws GraphQLException with messages when the body carries errors', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(fixture('graphql_error'), 200),
    ]);

    try {
        (new BufferClient)->query('query { account { id } }');
        $this->fail('Expected GraphQLException.');
    } catch (GraphQLException $exception) {
        expect($exception->messages())->toBe(['The API key is invalid.'])
            ->and($exception->errors)->toHaveCount(1);
    }
});

it('does not throw on HTTP errors when throw_on_http_error is false', function () {
    config(['buffer.throw_on_http_error' => false]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('server_error'), 500),
    ]);

    $data = (new BufferClient)->query('query { account { id } }');

    expect($data)->toMatchArray(['message' => 'Internal server error']);
});

it('does not throw on graphql errors when throw_on_graphql_error is false', function () {
    config(['buffer.throw_on_graphql_error' => false]);

    Http::fake([
        'api.buffer.com*' => Http::response(fixture('graphql_error'), 200),
    ]);

    $data = (new BufferClient)->query('query { account { id } }');

    expect($data)->toBe([]);
});

it('returns an empty array when the response has no data', function () {
    Http::fake([
        'api.buffer.com*' => Http::response(['data' => null], 200),
    ]);

    $data = (new BufferClient)->query('query { account { id } }');

    expect($data)->toBe([]);
});
