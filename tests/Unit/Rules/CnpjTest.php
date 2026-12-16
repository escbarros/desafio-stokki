<?php

namespace Tests\Unit\Rules;

use App\Rules\Cnpj;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CnpjTest extends TestCase
{
    #[TestWith(['11.222.333/0001-81'])]
    #[TestWith(['11222333000181'])]
    public function test_ut_03_accepts_valid_cnpj_with_and_without_mask(string $cnpj): void
    {
        $this->assertTrue($this->validator($cnpj)->passes());
    }

    #[TestWith(['11222333000182'])]
    #[TestWith(['11222333000171'])]
    public function test_ut_04_rejects_cnpj_with_wrong_check_digit(string $cnpj): void
    {
        $this->assertTrue($this->validator($cnpj)->fails());
    }

    #[TestWith(['11111111111111'])]
    #[TestWith(['1122233300018'])]
    #[TestWith(['1122233300018A'])]
    public function test_ut_05_rejects_cnpj_with_repeated_digits_wrong_length_or_letters(string $cnpj): void
    {
        $this->assertTrue($this->validator($cnpj)->fails());
    }

    public function test_rejects_non_string_value_with_translated_message(): void
    {
        $validator = $this->validator(11222333000181);

        $this->assertSame(['cnpj' => ['O campo cnpj deve ser um CNPJ válido.']], $validator->errors()->toArray());
    }

    private function validator(mixed $cnpj): Validator
    {
        return ValidatorFacade::make(['cnpj' => $cnpj], ['cnpj' => [new Cnpj]]);
    }
}
