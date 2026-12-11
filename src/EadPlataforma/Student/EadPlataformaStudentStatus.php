<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Student;

enum EadPlataformaStudentStatus: int
{
    case AwaitingConfirmation = 0;
    case Confirmed = 1;
    case Blocked = 2;

    public static function fromCode(?int $code): ?self
    {
        return $code === null ? null : self::tryFrom($code);
    }
}
