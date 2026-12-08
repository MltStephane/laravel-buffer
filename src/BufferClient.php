<?php

namespace Mltstephane\LaravelBuffer;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Mltstephane\LaravelBuffer\Exceptions\ApiException;
use Mltstephane\LaravelBuffer\Exceptions\AuthenticationException;
use Mltstephane\LaravelBuffer\Exceptions\BufferException;
use Mltstephane\LaravelBuffer\Exceptions\BufferNetworkException;
use Mltstephane\LaravelBuffer\Exceptions\GraphQLException;
use Mltstephane\LaravelBuffer\Exceptions\RateLimitExceededException;
use Throwable;

/**
 * Low-level GraphQL client for the Buffer API v2.
 *
 * Every request is a POST to the configured base URL with a JSON body of
 * {"query": ..., "variables": ...}. Responses carrying an HTTP error status
 * or a GraphQL errors[] block are converted to typed exceptions, unless the
 * corresponding config flags disable throwing.
 */
final class BufferClient
{
    private readonly string $apiKey;

    /**
     * @param  string|null  $apiKey  Overrides config('buffer.api_key'). Useful for multi-tenant setups and tests.
     */
    public function __construct(?string $apiKey = null)
    {
        $this->apiKey = $apiKey ?? (string) config('buffer.api_key');
    }

    /**
     * Execute a GraphQL query and return the decoded "data" object.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function query(string $query, array $variables = []): array
    {
        return $this->execute($query, $variables);
    }

    /**
     * Execute a GraphQL mutation and return the decoded "data" object.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function mutate(string $query, array $variables = []): array
    {
        return $this->execute($query, $variables);
    }

    /**
     * Resolve the organization id to use for a request: the explicit value
     * wins, then the configured default, then an error.
     */
    public function organizationId(?string $organizationId = null): string
    {
        $organizationId ??= (string) config('buffer.organization_id');

        if ($organizationId === '') {
            throw new GraphQLException(
                [['message' => 'organizationId is required. Pass one explicitly or set BUFFER_ORGANIZATION_ID.']],
                'organizationId is required.'
            );
        }

        return $organizationId;
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    private function execute(string $query, array $variables = []): array
    {
        $config = config('buffer');

        $retryTimes = (int) ($config['retry']['times'] ?? 0);
        $throwOnHttpError = (bool) ($config['throw_on_http_error'] ?? true);

        $request = Http::withHeaders($this->headers())
            ->timeout((int) ($config['timeout'] ?? 30))
            ->connectTimeout((int) ($config['connect_timeout'] ?? 5));

        if ($retryTimes > 0) {
            $request = $this->withRetry($request, $retryTimes, $throwOnHttpError);
        }

        try {
            $response = $request->post((string) ($config['base_url'] ?? 'https://api.buffer.com'), [
                'query' => $query,
                // An empty PHP array encodes as a JSON list, which the API refuses with a 400.
                'variables' => $variables === [] ? new \stdClass : $variables,
            ]);
        } catch (RequestException $exception) {
            // With retry enabled and throw = true, Laravel throws the last
            // failed response as a RequestException once attempts are
            // exhausted. Unwrap it and let the mapping below handle it.
            if ($exception->response === null) {
                throw $exception;
            }

            $response = $exception->response;
        } catch (ConnectionException $exception) {
            // Transport-level failure (timeout, refused connection, DNS...).
            throw new BufferNetworkException($exception->getMessage(), $exception);
        }

        return $this->hydrate($response, $throwOnHttpError);
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return array_merge([
            'Authorization' => 'Bearer '.$this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], array_map('strval', (array) (config('buffer.headers') ?? [])));
    }

    private function withRetry(PendingRequest $request, int $times, bool $throwOnHttpError): PendingRequest
    {
        $defaultSleep = (int) (config('buffer.retry.sleep') ?? 100);

        return $request->retry(
            $times,
            // Sleep: honor Retry-After on 429 responses, otherwise the
            // configured sleep. Returned value is in milliseconds.
            function (int $attempt, Throwable $exception) use ($defaultSleep): int {
                $retryAfter = $this->retryAfter($exception);

                return $retryAfter !== null ? $retryAfter * 1000 : $defaultSleep;
            },
            // Only retry rate limited responses, never other 4xx errors.
            function (Throwable $exception): bool {
                return $exception instanceof RequestException
                    && $exception->response !== null
                    && $exception->response->status() === 429;
            },
            $throwOnHttpError
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrate(Response $response, bool $throwOnHttpError): array
    {
        $status = $response->status();

        if ($status === 401) {
            $this->throwOrReturn($throwOnHttpError, fn () => new AuthenticationException);

            return $this->decodedBody($response);
        }

        if ($status === 429) {
            $retryAfter = $this->retryAfter($response);
            $this->throwOrReturn(
                $throwOnHttpError,
                fn () => new RateLimitExceededException($retryAfter)
            );

            return $this->decodedBody($response);
        }

        if ($status >= 400) {
            $this->throwOrReturn(
                $throwOnHttpError,
                fn () => new ApiException($status, $this->decodedBody($response))
            );

            return $this->decodedBody($response);
        }

        $body = $this->decodedBody($response);

        if (isset($body['errors']) && is_array($body['errors']) && $body['errors'] !== []) {
            $this->throwOrReturn(
                (bool) (config('buffer.throw_on_graphql_error') ?? true),
                fn () => new GraphQLException($body['errors'])
            );
        }

        return $body['data'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodedBody(Response $response): array
    {
        $body = $response->json();

        return is_array($body) ? $body : [];
    }

    /**
     * @param  callable(): BufferException  $exception
     */
    private function throwOrReturn(bool $throw, callable $exception): void
    {
        if ($throw) {
            throw $exception();
        }
    }

    /**
     * Extract Retry-After (in seconds) from a response or from an exception
     * wrapping one. Supports both the delta-seconds and HTTP-date formats.
     */
    private function retryAfter(Response|Throwable $source): ?int
    {
        $response = $source instanceof Response
            ? $source
            : ($source instanceof RequestException ? $source->response : null);

        if ($response === null) {
            return null;
        }

        $value = trim((string) $response->header('Retry-After'));

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            return (int) $value;
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return null;
        }

        return max(0, $timestamp - time());
    }
}
