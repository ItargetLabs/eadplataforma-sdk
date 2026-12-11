<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Unit;

use EadPlataformaSdk\Environment;
use EadPlataformaSdk\Exception\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    #[DataProvider('urls')]
    public function testFromUrlNormalizesTheApiPath(string $input): void
    {
        $environment = Environment::fromUrl($input);

        $this->assertSame('https://escola.eadplataforma.app', $environment->getBaseUrl());
        $this->assertSame('https://escola.eadplataforma.app/api/1/', $environment->getApiUrl());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function urls(): array
    {
        return [
            'host' => ['https://escola.eadplataforma.app'],
            'trailing slash' => ['https://escola.eadplataforma.app/'],
            'with api path' => ['https://escola.eadplataforma.app/api/1'],
            'with api path and slash' => [' https://escola.eadplataforma.app/api/1/ '],
        ];
    }

    public function testAcceptsCustomDomain(): void
    {
        $this->assertSame(
            'https://cursos.minhaescola.com.br/api/1/',
            Environment::fromUrl('https://cursos.minhaescola.com.br')->getApiUrl()
        );
    }

    public function testFromSubdomain(): void
    {
        $this->assertSame(
            'https://minha-escola.eadplataforma.app',
            Environment::fromSubdomain('Minha-Escola')->getBaseUrl()
        );
    }

    #[DataProvider('invalidUrls')]
    public function testRejectsInvalidUrl(string $url): void
    {
        $this->expectException(ValidationException::class);

        Environment::fromUrl($url);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidUrls(): array
    {
        return [
            'empty' => [''],
            'not a url' => ['escola'],
            'http' => ['http://escola.eadplataforma.app'],
        ];
    }

    public function testRejectsInvalidSubdomain(): void
    {
        $this->expectException(ValidationException::class);

        Environment::fromSubdomain('escola.com/x');
    }
}
