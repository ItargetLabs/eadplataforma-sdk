<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Support;

use DateTimeImmutable;
use DateTimeInterface;
use EadPlataformaSdk\Exception\ValidationException;

/**
 * Conversões entre os valores da API (que mistura "1" e 1, "" e null)
 * e os tipos usados nos DTOs.
 *
 * @internal
 */
final class Value
{
    public static function int(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1) {
            return (int) trim($value);
        }

        if (is_float($value)) {
            return (int) $value;
        }

        return null;
    }

    public static function string(mixed $value): ?string
    {
        if (is_string($value)) {
            return trim($value) === '' ? null : $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return null;
    }

    public static function bool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $int = self::int($value);

        return $int === null ? null : $int !== 0;
    }

    /**
     * Lê datas "Y-m-d H:i:s" ou "Y-m-d". Datas zeradas ("0000-00-00…") viram null.
     */
    public static function dateTime(mixed $value): ?DateTimeImmutable
    {
        $string = self::string($value);
        if ($string === null || str_starts_with($string, '0000-00-00')) {
            return null;
        }

        foreach (['!Y-m-d H:i:s', '!Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $string);
            if ($date !== false) {
                return $date;
            }
        }

        return null;
    }

    /**
     * Formata uma data para envio. Strings precisam já estar no formato pedido.
     *
     * @param string $format 'Y-m-d' (filtros) ou 'Y-m-d H:i:s' (períodos da matrícula)
     */
    public static function formatDate(DateTimeInterface|string|null $value, string $format, string $field): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format($format);
        }

        $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
        if ($date === false || $date->format($format) !== $value) {
            throw new ValidationException(sprintf('%s must be in the format %s', $field, $format));
        }

        return $value;
    }
}
