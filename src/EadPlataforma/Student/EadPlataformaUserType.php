<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Student;

enum EadPlataformaUserType: int
{
    case Student = 1;
    case Tutor = 2;
    case Teacher = 3;
    case Administrator = 4;

    public static function fromCode(?int $code): ?self
    {
        return $code === null ? null : self::tryFrom($code);
    }
}
