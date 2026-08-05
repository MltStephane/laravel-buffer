<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API key
    |--------------------------------------------------------------------------
    |
    | The Buffer API v2 key used to authenticate against the GraphQL API.
    | Find or create yours at https://buffer.com/developers/api/v2/oauth
    |
    */

    'api_key' => env('BUFFER_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | The GraphQL endpoint. Override it only when you need to point the
    | package at a proxy, a staging environment or a test server.
    |
    */

    'base_url' => env('BUFFER_API_URL', 'https://api.buffer.com'),

    /*
    |--------------------------------------------------------------------------
    | Default organization
    |--------------------------------------------------------------------------
    |
    | The organization used by default by resources that require one
    | (channels, posts). When null, you must pass an explicit organization
    | id to the resource methods that need it.
    |
    */

    'organization_id' => env('BUFFER_ORGANIZATION_ID'),

    /*
    |--------------------------------------------------------------------------
    | Request timeouts (seconds)
    |--------------------------------------------------------------------------
    |
    | timeout         : maximum time allowed for the whole request.
    | connect_timeout : maximum time allowed to establish the connection.
    |
    */

    'timeout' => (int) env('BUFFER_TIMEOUT', 30),

    'connect_timeout' => (int) env('BUFFER_CONNECT_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Retry policy
    |--------------------------------------------------------------------------
    |
    | times : total number of attempts (1 initial + N-1 retries). Set to 0
    |         to disable retrying entirely.
    | sleep : milliseconds to wait between attempts. When the API responds
    |         with 429 and a Retry-After header, Retry-After is honored
    |         instead of this value.
    |
    | Only HTTP 429 responses are retried; other client errors (4xx) are not.
    |
    */

    'retry' => [
        'times' => (int) env('BUFFER_RETRY_TIMES', 2),
        'sleep' => (int) env('BUFFER_RETRY_SLEEP', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Exceptions
    |--------------------------------------------------------------------------
    |
    | throw_on_http_error      : when false, non-200 HTTP statuses do not
    |                            throw (the decoded body is returned as-is).
    | throw_on_graphql_error   : when false, a GraphQL errors[] block in the
    |                            response body does not throw either.
    |
    | GraphQL errors always take precedence over HTTP status mapping: a 200
    | response carrying an errors[] block throws GraphQLException.
    |
    */

    'throw_on_http_error' => filter_var(env('BUFFER_THROW_ON_HTTP_ERROR', true), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true,

    'throw_on_graphql_error' => filter_var(env('BUFFER_THROW_ON_GRAPHQL_ERROR', true), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true,

    /*
    |--------------------------------------------------------------------------
    | Additional request headers
    |--------------------------------------------------------------------------
    |
    | Merged into every request. The Authorization and Content-Type headers
    | are always set by the package.
    |
    */

    'headers' => [
        'User-Agent' => 'mltstephane/laravel-buffer/1.0',
    ],

];
