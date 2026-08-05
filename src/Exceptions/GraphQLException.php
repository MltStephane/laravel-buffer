<?php

namespace Mltstephane\LaravelBuffer\Exceptions;

class GraphQLException extends BufferException
{
    /**
     * @param  array<int, array<string, mixed>>  $errors  The GraphQL errors[] block.
     */
    public function __construct(
        public readonly array $errors = [],
        string $message = 'The Buffer GraphQL API returned an error.'
    ) {
        parent::__construct($message);
    }

    /**
     * Human-readable messages of every GraphQL error.
     *
     * @return array<int, string>
     */
    public function messages(): array
    {
        return array_map(
            static fn (array $error): string => (string) ($error['message'] ?? 'Unknown GraphQL error.'),
            $this->errors
        );
    }
}
