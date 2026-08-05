<?php

use Mltstephane\LaravelBuffer\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * Load a JSON fixture from tests/Fixtures as an array.
 *
 * @return array<string, mixed>
 */
function fixture(string $name): array
{
    $path = __DIR__.'/Fixtures/'.$name.'.json';

    $decoded = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

    return is_array($decoded) ? $decoded : [];
}
