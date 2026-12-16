<?php

namespace App\Services\ViaCep;

final readonly class ViaCepAddress
{
    public function __construct(
        public string $zipCode,
        public string $state,
        public string $city,
        public ?string $neighborhood,
        public ?string $street,
        public ?string $complement,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromResponse(array $payload): ?self
    {
        if (filter_var($payload['erro'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $zipCode = self::text($payload, 'cep');
        $state = self::text($payload, 'uf');
        $city = self::text($payload, 'localidade');

        if ($zipCode === null || $state === null || $city === null) {
            throw new ViaCepException;
        }

        return new self(
            zipCode: str_replace('-', '', $zipCode),
            state: $state,
            city: $city,
            neighborhood: self::text($payload, 'bairro'),
            street: self::text($payload, 'logradouro'),
            complement: self::text($payload, 'complemento'),
        );
    }

    /**
     * @return array{zip_code: string, state: string, city: string, neighborhood: ?string, street: ?string, complement: ?string}
     */
    public function toArray(): array
    {
        return [
            'zip_code' => $this->zipCode,
            'state' => $this->state,
            'city' => $this->city,
            'neighborhood' => $this->neighborhood,
            'street' => $this->street,
            'complement' => $this->complement,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function text(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
