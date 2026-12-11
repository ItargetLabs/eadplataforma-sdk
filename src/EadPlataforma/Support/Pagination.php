<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Support;

use EadPlataformaSdk\Exception\ValidationException;

/**
 * Parâmetros de paginação comuns às listagens (paginate, limit, offset).
 */
final class Pagination
{
    public function __construct(
        public readonly ?int $limit = null,
        public readonly ?int $offset = null,
        public readonly ?int $paginate = null
    ) {
        Assert::positive('limit', $this->limit);

        if ($this->offset !== null && $this->offset < 0) {
            throw new ValidationException('offset must not be negative');
        }
    }

    /**
     * @return array<string, int|null>
     */
    public function toQuery(): array
    {
        return [
            'paginate' => $this->paginate,
            'limit' => $this->limit,
            'offset' => $this->offset,
        ];
    }
}
