<?php

namespace App\Jobs;

use App\Models\Export;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateOrdersCsv implements ShouldQueue
{
    use Queueable;

    public function __construct(public Export $export) {}

    public function handle(): void {}
}
