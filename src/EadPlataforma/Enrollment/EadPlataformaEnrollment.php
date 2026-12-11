<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Enrollment;

use DateTimeImmutable;
use EadPlataformaSdk\Support\Value;

/**
 * Matrícula retornada pela API. O id vem com nomes diferentes conforme o endpoint:
 * a busca (GET) devolve "matricula_id" e traz dados do aluno e do curso;
 * o cadastro (POST) devolve "id" e traz só os campos da matrícula.
 * Campos não mapeados continuam disponíveis em $raw.
 */
final class EadPlataformaEnrollment
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly int $id,
        public readonly int $studentId,
        public readonly int $courseId,
        public readonly ?EadPlataformaEnrollmentStatus $status,
        public readonly ?EadPlataformaEnrollmentOrigin $origin = null,
        public readonly ?DateTimeImmutable $registeredAt = null,
        public readonly ?DateTimeImmutable $startsAt = null,
        public readonly ?DateTimeImmutable $expiresAt = null,
        public readonly ?DateTimeImmutable $supportUntil = null,
        public readonly ?string $studentName = null,
        public readonly ?string $studentEmail = null,
        public readonly ?string $courseTitle = null,
        public readonly ?int $subscriptionId = null,
        public readonly ?int $groupId = null,
        public readonly ?string $groupName = null,
        public readonly ?string $coupon = null,
        public readonly ?string $progress = null,
        public readonly array $raw = []
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromApi(array $data): self
    {
        return new self(
            id: Value::int($data['matricula_id'] ?? $data['id'] ?? null) ?? 0,
            studentId: Value::int($data['aluno_id'] ?? null) ?? 0,
            courseId: Value::int($data['curso_id'] ?? null) ?? 0,
            status: EadPlataformaEnrollmentStatus::fromCode(Value::int($data['status'] ?? null)),
            origin: EadPlataformaEnrollmentOrigin::fromCode(Value::int($data['origem'] ?? null)),
            registeredAt: Value::dateTime($data['cadastro'] ?? null),
            startsAt: Value::dateTime($data['inicio'] ?? null),
            expiresAt: Value::dateTime($data['expira'] ?? null),
            supportUntil: Value::dateTime($data['suporte'] ?? null),
            studentName: Value::string($data['aluno_nome'] ?? null),
            studentEmail: Value::string($data['aluno_email'] ?? null),
            courseTitle: Value::string($data['titulo_curso'] ?? null),
            subscriptionId: Value::int($data['assinatura_id'] ?? null),
            groupId: Value::int($data['grupo_id'] ?? null),
            groupName: Value::string($data['grupo_nome'] ?? null),
            coupon: Value::string($data['cupom'] ?? null),
            progress: Value::string($data['situacao'] ?? null),
            raw: $data
        );
    }

    public function isActive(): bool
    {
        return $this->status === EadPlataformaEnrollmentStatus::Active;
    }
}
