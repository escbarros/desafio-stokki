<?php

namespace App\Support;

use Illuminate\Support\Facades\Redis;

class DataVersion
{
    private const KEY = 'data_version';

    public function current(): int
    {
        return (int) Redis::get(self::KEY);
    }

    public function increment(): int
    {
        return (int) Redis::incr(self::KEY);
    }
}
