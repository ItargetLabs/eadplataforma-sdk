<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Enrollment;

enum EadPlataformaEnrollmentStatus: int
{
    case Active = 1;
    case Suspended = 2;
    case Cancelled = 3;
    case Expired = 4;

    public static function fromCode(?int $code): ?self
    {
        return $code === null ? null : self::tryFrom($code);
    }

    public function isActive(): bool
    {
        return $this === self::Active;
    }
}
