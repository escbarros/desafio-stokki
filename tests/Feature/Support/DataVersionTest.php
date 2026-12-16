<?php

namespace Tests\Feature\Support;

use App\Support\DataVersion;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class DataVersionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Redis::del('data_version');
    }

    public function test_current_is_zero_before_any_change(): void
    {
        $this->assertSame(0, app(DataVersion::class)->current());
    }

    public function test_increment_returns_the_new_version(): void
    {
        $dataVersion = app(DataVersion::class);

        $this->assertSame(1, $dataVersion->increment());
        $this->assertSame(2, $dataVersion->increment());
        $this->assertSame(2, $dataVersion->current());
    }
}
