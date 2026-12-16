<?php

namespace App\Services\ViaCep;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

final class ViaCepException extends HttpException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(502, 'ViaCEP unavailable or returned an invalid response.', $previous);
    }
}
