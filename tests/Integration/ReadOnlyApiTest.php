<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Integration;

use EadPlataformaSdk\EadPlataforma;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentFilter;
use EadPlataformaSdk\Environment;
use EadPlataformaSdk\Store;
use EadPlataformaSdk\Student\EadPlataformaStudentFilter;
use EadPlataformaSdk\Support\Pagination;
use PHPUnit\Framework\TestCase;

/**
 * Chama a API real só com consultas (nada é criado nem cancelado).
 * As credenciais vêm de EADPLATAFORMA_TOKEN e EADPLATAFORMA_BASE_URL, que são
 * só do ambiente de desenvolvimento (o SDK em si não lê variáveis de ambiente):
 * `make setup-env`, preencha o .env e recrie o container (`make down up`).
 */
final class ReadOnlyApiTest extends TestCase
{
    private EadPlataforma $sdk;

    protected function setUp(): void
    {
        $token = getenv('EADPLATAFORMA_TOKEN');
        $baseUrl = getenv('EADPLATAFORMA_BASE_URL');

        if (
            !is_string($token) || $token === '' || str_starts_with($token, 'your_')
            || !is_string($baseUrl) || str_contains($baseUrl, 'seu-subdominio')
        ) {
            $this->markTestSkipped('EADPLATAFORMA_TOKEN / EADPLATAFORMA_BASE_URL not configured');
        }

        $this->sdk = new EadPlataforma(new Store($token, Environment::fromUrl($baseUrl)));
    }

    public function testSearchStudentsAndFindTheFirstOneById(): void
    {
        $students = $this->sdk->searchStudents(new EadPlataformaStudentFilter(pagination: new Pagination(limit: 2)));

        if ($students === []) {
            $this->markTestSkipped('The platform has no students');
        }

        $this->assertLessThanOrEqual(2, count($students));
        $this->assertGreaterThan(0, $students[0]->id);

        $found = $this->sdk->findStudent($students[0]->id);
        $this->assertSame($students[0]->id, $found?->id);
    }

    public function testSearchEnrollmentsAndFindTheFirstOneById(): void
    {
        $enrollments = $this->sdk->searchEnrollments(
            new EadPlataformaEnrollmentFilter(pagination: new Pagination(limit: 2)),
        );

        if ($enrollments === []) {
            $this->markTestSkipped('The platform has no enrollments');
        }

        $this->assertLessThanOrEqual(2, count($enrollments));
        $this->assertGreaterThan(0, $enrollments[0]->id);
        $this->assertNotNull($enrollments[0]->status);

        $found = $this->sdk->findEnrollment($enrollments[0]->id);
        $this->assertSame($enrollments[0]->id, $found?->id);
    }
}
