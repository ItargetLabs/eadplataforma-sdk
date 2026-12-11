<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Exception;

use Throwable;

/**
 * A API respondeu com erro. O código da exceção é o status HTTP
 * (ou o http_status do envelope, quando a API o informa).
 *
 * Status documentados: 401 token inválido, 404 não encontrado,
 * 406 dados inválidos, 409 conflito, 429 excesso de requisições, 500.
 */
final class ApiException extends EadPlataformaException
{
    /**
     * @param array<int|string, mixed>|null $body Corpo da resposta decodificado, se for JSON
     */
    public function __construct(
        string $message,
        int $statusCode,
        private readonly ?array $body = null,
        private readonly string $rawBody = '',
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }

    /**
     * @return array<int|string, mixed>|null
     */
    public function getBody(): ?array
    {
        return $this->body;
    }

    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    /**
     * Campos rejeitados pela API (respostas 404/406 trazem a lista em "data").
     *
     * @return list<string>
     */
    public function getInvalidFields(): array
    {
        $data = $this->body['data'] ?? null;
        if (!is_array($data)) {
            return [];
        }

        return array_values(array_filter($data, 'is_string'));
    }

    public function isUnauthorized(): bool
    {
        return $this->getCode() === 401;
    }

    public function isNotFound(): bool
    {
        return $this->getCode() === 404;
    }

    public function isConflict(): bool
    {
        return $this->getCode() === 409;
    }

    public function isRateLimited(): bool
    {
        return $this->getCode() === 429;
    }

    public function isClientError(): bool
    {
        return $this->getCode() >= 400 && $this->getCode() < 500;
    }

    public function isServerError(): bool
    {
        return $this->getCode() >= 500;
    }
}
