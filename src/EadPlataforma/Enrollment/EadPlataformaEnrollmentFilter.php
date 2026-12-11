<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Enrollment;

use DateTimeInterface;
use EadPlataformaSdk\Support\Assert;
use EadPlataformaSdk\Support\Pagination;
use EadPlataformaSdk\Support\Value;

/**
 * Filtros de GET /api/1/enrollment. Todos opcionais; combine à vontade.
 */
final class EadPlataformaEnrollmentFilter
{
    /**
     * @param int|null $id Id da matrícula
     * @param int|null $studentId Id do usuário ("usuario_id")
     * @param DateTimeInterface|string|null $accessStartFrom Início do acesso a partir de (yyyy-mm-dd)
     * @param DateTimeInterface|string|null $accessStartUntil Início do acesso até (yyyy-mm-dd)
     * @param DateTimeInterface|string|null $registeredFrom Cadastradas a partir de (yyyy-mm-dd)
     */
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?int $studentId = null,
        public readonly ?int $courseId = null,
        public readonly ?int $groupId = null,
        public readonly ?int $subscriptionId = null,
        public readonly ?string $coupon = null,
        public readonly DateTimeInterface|string|null $accessStartFrom = null,
        public readonly DateTimeInterface|string|null $accessStartUntil = null,
        public readonly DateTimeInterface|string|null $registeredFrom = null,
        public readonly ?Pagination $pagination = null
    ) {
        Assert::positive('id', $this->id);
        Assert::positive('studentId', $this->studentId);
        Assert::positive('courseId', $this->courseId);
        Assert::positive('groupId', $this->groupId);
        Assert::positive('subscriptionId', $this->subscriptionId);
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toQuery(): array
    {
        return [
            'id' => $this->id,
            'usuario_id' => $this->studentId,
            'curso' => $this->courseId,
            'grupo' => $this->groupId,
            'assinatura_id' => $this->subscriptionId,
            'cupom' => $this->coupon,
            'data_inicio' => Value::formatDate($this->accessStartFrom, 'Y-m-d', 'accessStartFrom'),
            'data_fim' => Value::formatDate($this->accessStartUntil, 'Y-m-d', 'accessStartUntil'),
            'data_cadastro' => Value::formatDate($this->registeredFrom, 'Y-m-d', 'registeredFrom'),
            ...($this->pagination?->toQuery() ?? []),
        ];
    }
}
