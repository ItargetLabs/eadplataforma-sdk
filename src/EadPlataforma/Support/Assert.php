<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Support;

use EadPlataformaSdk\Exception\ValidationException;

/**
 * Validações compartilhadas por filtros e requests. Valores null são ignorados:
 * só valida o que foi informado.
 *
 * @internal
 */
final class Assert
{
    public static function positive(string $field, ?int $value): void
    {
        if ($value !== null && $value < 1) {
            throw new ValidationException($field . ' must be greater than zero');
        }
    }

    public static function maxLength(string $field, ?string $value, int $max): void
    {
        if ($value !== null && mb_strlen($value) > $max) {
            throw new ValidationException(sprintf('%s must have at most %d characters', $field, $max));
        }
    }
}
