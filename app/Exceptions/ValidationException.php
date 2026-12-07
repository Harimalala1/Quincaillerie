<?php

declare(strict_types=1);

namespace App\Exceptions;

use InvalidArgumentException;

final class ValidationException extends InvalidArgumentException
{
    public function __construct(
        private readonly array $errors
    ) {
        parent::__construct('Les données du produit sont invalides.');
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
