<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Unit;

use EadPlataformaSdk\EadPlataformaBaseClient;

/**
 * Expõe os métodos protegidos da BaseClient para teste.
 */
final class TestableClient extends EadPlataformaBaseClient
{
    /**
     * @param array<string, scalar|null> $query
     * @return array<int|string, mixed>
     */
    public function callGet(string $path, array $query = []): array
    {
        return $this->get($path, $query);
    }

    /**
     * @param array<string, scalar|null> $fields
     * @return array<int|string, mixed>
     */
    public function callPostForm(string $path, array $fields): array
    {
        return $this->postForm($path, $fields);
    }

    /**
     * @return array<int|string, mixed>
     */
    public function callDelete(string $path): array
    {
        return $this->delete($path);
    }

    /**
     * @param array<int|string, mixed> $body
     * @return list<array<string, mixed>>
     */
    public function callExtractList(array $body): array
    {
        return $this->extractList($body);
    }
}
