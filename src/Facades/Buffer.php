<?php

namespace Mltstephane\LaravelBuffer\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Mltstephane\LaravelBuffer\Resources\AccountResource account()
 * @method static \Mltstephane\LaravelBuffer\Resources\ChannelResource channels()
 * @method static \Mltstephane\LaravelBuffer\Resources\PostResource posts()
 * @method static \Mltstephane\LaravelBuffer\Resources\PublicationResource publications()
 * @method static \Mltstephane\LaravelBuffer\BufferClient graphql()
 *
 * @see \Mltstephane\LaravelBuffer\Buffer
 */
class Buffer extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'laravel-buffer';
    }
}
