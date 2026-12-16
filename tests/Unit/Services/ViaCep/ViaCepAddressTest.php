<?php

namespace Tests\Unit\Services\ViaCep;

use App\Services\ViaCep\ViaCepAddress;
use App\Services\ViaCep\ViaCepException;
use PHPUnit\Framework\TestCase;

class ViaCepAddressTest extends TestCase
{
    public function test_ut_10_maps_viacep_fields_to_app_fields(): void
    {
        $address = ViaCepAddress::fromResponse([
            'cep' => '01310-100',
            'logradouro' => 'Avenida Paulista',
            'complemento' => 'de 612 a 1510 - lado par',
            'unidade' => '',
            'bairro' => 'Bela Vista',
            'localidade' => 'São Paulo',
            'uf' => 'SP',
            'estado' => 'São Paulo',
            'regiao' => 'Sudeste',
            'ibge' => '3550308',
            'gia' => '1004',
            'ddd' => '11',
            'siafi' => '7107',
        ]);

        $this->assertSame([
            'zip_code' => '01310100',
            'state' => 'SP',
            'city' => 'São Paulo',
            'neighborhood' => 'Bela Vista',
            'street' => 'Avenida Paulista',
            'complement' => 'de 612 a 1510 - lado par',
        ], $address?->toArray());
    }

    public function test_ut_11_error_flag_means_zip_code_not_found(): void
    {
        $this->assertNull(ViaCepAddress::fromResponse(['erro' => true]));
        $this->assertNull(ViaCepAddress::fromResponse(['erro' => 'true']));
    }

    public function test_empty_optional_fields_become_null(): void
    {
        $address = ViaCepAddress::fromResponse([
            'cep' => '78175-000',
            'logradouro' => '',
            'complemento' => '',
            'bairro' => '',
            'localidade' => 'Poconé',
            'uf' => 'MT',
        ]);

        $this->assertNull($address?->neighborhood);
        $this->assertNull($address?->street);
        $this->assertNull($address?->complement);
    }

    public function test_payload_without_required_fields_is_rejected(): void
    {
        $this->expectException(ViaCepException::class);

        ViaCepAddress::fromResponse(['uf' => 'SP']);
    }
}
