<?php

namespace App\Services\ViaCep;

final readonly class ViaCepLookup
{
    public function __construct(
        public ViaCepAddress $address,
        public bool $cached,
    ) {}
}
