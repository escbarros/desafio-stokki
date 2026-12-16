<?php

namespace App\Services\ViaCep;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ViaCepClient
{
    private const CACHE_DAYS = 30;

    public function lookup(string $zipCode): ?ViaCepLookup
    {
        $cacheKey = "viacep:{$zipCode}";
        $cached = Cache::get($cacheKey);
        $cachedAddress = is_array($cached) ? ViaCepAddress::fromResponse($cached) : null;

        if ($cachedAddress !== null) {
            return new ViaCepLookup($cachedAddress, cached: true);
        }

        $payload = $this->request($zipCode)->json();

        if (! is_array($payload)) {
            throw new ViaCepException;
        }

        $address = ViaCepAddress::fromResponse($payload);

        if ($address === null) {
            return null;
        }

        Cache::put($cacheKey, $payload, now()->addDays(self::CACHE_DAYS));

        return new ViaCepLookup($address, cached: false);
    }

    private function request(string $zipCode): Response
    {
        $timeout = (int) config('services.viacep.timeout');

        try {
            $response = Http::baseUrl((string) config('services.viacep.url'))
                ->acceptJson()
                ->connectTimeout($timeout)
                ->timeout($timeout)
                ->get("{$zipCode}/json/");
        } catch (ConnectionException $exception) {
            throw new ViaCepException($exception);
        }

        if ($response->failed()) {
            throw new ViaCepException($response->toException());
        }

        return $response;
    }
}
