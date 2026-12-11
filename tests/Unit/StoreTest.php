<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Unit;

use EadPlataformaSdk\Environment;
use EadPlataformaSdk\Exception\ValidationException;
use EadPlataformaSdk\Store;
use PHPUnit\Framework\TestCase;

final class StoreTest extends TestCase
{
    public function testHoldsCredentials(): void
    {
        $environment = Environment::fromUrl('https://escola.eadplataforma.app');
        $store = new Store('token', $environment);

        $this->assertSame('token', $store->getToken());
        $this->assertSame($environment, $store->getEnvironment());
    }

    public function testRequiresToken(): void
    {
        $this->expectException(ValidationException::class);

        new Store('  ', Environment::fromUrl('https://escola.eadplataforma.app'));
    }
}
