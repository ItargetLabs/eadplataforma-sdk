<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Student;

use DateTimeInterface;
use EadPlataformaSdk\Exception\ValidationException;
use EadPlataformaSdk\Support\Assert;
use EadPlataformaSdk\Support\Pagination;
use EadPlataformaSdk\Support\Value;

/**
 * Filtros de GET /api/1/student. Todos opcionais; combine à vontade.
 */
final class EadPlataformaStudentFilter
{
    /**
     * @param string|null $cpf Com ou sem máscara
     * @param DateTimeInterface|string|null $registeredFrom Início do período de cadastro (yyyy-mm-dd)
     * @param DateTimeInterface|string|null $registeredUntil Fim do período de cadastro (yyyy-mm-dd)
     */
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?string $email = null,
        public readonly ?string $cpf = null,
        public readonly ?EadPlataformaStudentStatus $status = null,
        public readonly DateTimeInterface|string|null $registeredFrom = null,
        public readonly DateTimeInterface|string|null $registeredUntil = null,
        public readonly ?Pagination $pagination = null
    ) {
        Assert::positive('id', $this->id);

        if ($this->cpf !== null && strlen((string) preg_replace('/\D/', '', $this->cpf)) !== 11) {
            throw new ValidationException('cpf must have 11 digits');
        }
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toQuery(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email !== null ? trim($this->email) : null,
            'cpf' => $this->cpf,
            'status' => $this->status?->value,
            'data_inicio' => Value::formatDate($this->registeredFrom, 'Y-m-d', 'registeredFrom'),
            'data_fim' => Value::formatDate($this->registeredUntil, 'Y-m-d', 'registeredUntil'),
            ...($this->pagination?->toQuery() ?? []),
        ];
    }
}
