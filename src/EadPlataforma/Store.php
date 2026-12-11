<?php

declare(strict_types=1);

namespace EadPlataformaSdk;

use EadPlataformaSdk\Exception\ValidationException;

final class Store
{
    public function __construct(
        private readonly string $token,
        private readonly Environment $environment
    ) {
        if (trim($this->token) === '') {
            throw new ValidationException('token is required');
        }
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getEnvironment(): Environment
    {
        return $this->environment;
    }
}
