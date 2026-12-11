<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Enrollment;

enum EadPlataformaEnrollmentOrigin: int
{
    case Free = 1;
    case Sale = 2;
    case Subscription = 3;
    case Group = 4;
    case Coupon = 5;
    case Api = 6;
    case Charge = 7;

    public static function fromCode(?int $code): ?self
    {
        return $code === null ? null : self::tryFrom($code);
    }
}
