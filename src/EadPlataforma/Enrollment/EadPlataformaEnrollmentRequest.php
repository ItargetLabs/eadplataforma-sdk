<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Enrollment;

use DateTimeInterface;
use EadPlataformaSdk\Support\Assert;
use EadPlataformaSdk\Support\Value;

/**
 * Corpo de POST /api/1/enrollment.
 */
final class EadPlataformaEnrollmentRequest
{
    /**
     * @param int $studentId Id do usuário ("usuario_id")
     * @param DateTimeInterface|string|null $expiresAt Fim do acesso (Y-m-d H:i:s)
     * @param DateTimeInterface|string|null $supportUntil Fim do suporte (Y-m-d H:i:s)
     */
    public function __construct(
        public readonly int $courseId,
        public readonly int $studentId,
        public readonly DateTimeInterface|string|null $expiresAt = null,
        public readonly DateTimeInterface|string|null $supportUntil = null
    ) {
        Assert::positive('courseId', $this->courseId);
        Assert::positive('studentId', $this->studentId);
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toArray(): array
    {
        return [
            'curso_id' => $this->courseId,
            'usuario_id' => $this->studentId,
            'expira' => Value::formatDate($this->expiresAt, 'Y-m-d H:i:s', 'expiresAt'),
            'suporte' => Value::formatDate($this->supportUntil, 'Y-m-d H:i:s', 'supportUntil'),
        ];
    }
}
