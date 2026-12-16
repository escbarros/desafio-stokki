<?php

namespace Tests\Unit\Rules;

use App\Rules\BrazilianState;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BrazilianStateTest extends TestCase
{
    #[TestWith(['SP'])]
    #[TestWith(['DF'])]
    public function test_ut_07_accepts_valid_state(string $state): void
    {
        $this->assertTrue($this->validator($state)->passes());
    }

    #[TestWith(['sp'])]
    #[TestWith(['XX'])]
    #[TestWith(['SPA'])]
    public function test_ut_07_rejects_lowercase_unknown_or_long_state(string $state): void
    {
        $this->assertSame(['state' => ['O campo state deve ser uma UF válida.']], $this->validator($state)->errors()->toArray());
    }

    private function validator(string $state): Validator
    {
        return ValidatorFacade::make(['state' => $state], ['state' => [new BrazilianState]]);
    }
}
