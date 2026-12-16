<?php

namespace Tests\Unit\Http\Requests\Carriers;

use App\Http\Requests\Carriers\CarrierRequest;
use Tests\TestCase;

class CarrierRequestTest extends TestCase
{
    public function test_ut_06_removes_cnpj_and_zip_code_masks(): void
    {
        $request = $this->prepared(['cnpj' => '12.345.678/0001-90', 'zip_code' => '01310-100']);

        $this->assertSame('12345678000190', $request->input('cnpj'));
        $this->assertSame('01310100', $request->input('zip_code'));
    }

    public function test_leaves_non_string_and_other_fields_untouched(): void
    {
        $request = $this->prepared(['cnpj' => 12345678000190, 'number' => 'S/N']);

        $this->assertSame(['cnpj' => 12345678000190, 'number' => 'S/N'], $request->all());
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function prepared(array $input): CarrierRequest
    {
        $request = new class extends CarrierRequest
        {
            public function prepare(): void
            {
                $this->prepareForValidation();
            }
        };

        $request->merge($input);
        $request->prepare();

        return $request;
    }
}
