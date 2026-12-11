<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Unit;

use DateTimeImmutable;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentFilter;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentOrigin;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentRequest;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentStatus;
use EadPlataformaSdk\Exception\ApiException;
use EadPlataformaSdk\Exception\ValidationException;
use EadPlataformaSdk\Support\Pagination;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

final class EadPlataformaEnrollmentClientTest extends SdkTestCase
{
    public function testSearchSendsAllFiltersAndMapsEnrollments(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([$this->enrollmentPayload()])]));

        $enrollments = $sdk->searchEnrollments(new EadPlataformaEnrollmentFilter(
            id: 1,
            studentId: 10,
            courseId: 20,
            groupId: 123,
            subscriptionId: 7,
            coupon: 'CHAVE',
            accessStartFrom: '2026-01-01',
            accessStartUntil: new DateTimeImmutable('2026-01-31'),
            registeredFrom: '2025-12-01',
            pagination: new Pagination(limit: 10, offset: 0, paginate: 1)
        ));

        $this->assertStringStartsWith(self::API_URL . 'enrollment?', (string) $this->lastRequest()->getUri());
        $this->assertSame([
            'id' => '1',
            'usuario_id' => '10',
            'curso' => '20',
            'grupo' => '123',
            'assinatura_id' => '7',
            'cupom' => 'CHAVE',
            'data_inicio' => '2026-01-01',
            'data_fim' => '2026-01-31',
            'data_cadastro' => '2025-12-01',
            'paginate' => '1',
            'limit' => '10',
            'offset' => '0',
        ], $this->lastRequestQuery());

        $this->assertCount(1, $enrollments);
        $enrollment = $enrollments[0];
        $this->assertSame(1, $enrollment->id);
        $this->assertSame(10, $enrollment->studentId);
        $this->assertSame(20, $enrollment->courseId);
        $this->assertSame(EadPlataformaEnrollmentStatus::Active, $enrollment->status);
        $this->assertTrue($enrollment->isActive());
        $this->assertSame(EadPlataformaEnrollmentOrigin::Group, $enrollment->origin);
        $this->assertSame('Nome do curso', $enrollment->courseTitle);
        $this->assertSame('Fulano', $enrollment->studentName);
        $this->assertSame(123, $enrollment->groupId);
        $this->assertSame('Em progresso', $enrollment->progress);
        $this->assertSame('2027-01-01 00:00:00', $enrollment->expiresAt?->format('Y-m-d H:i:s'));
    }

    public function testFindEnrollment(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([$this->enrollmentPayload()])]));

        $enrollment = $sdk->findEnrollment(1);

        $this->assertSame(['id' => '1'], $this->lastRequestQuery());
        $this->assertSame(1, $enrollment?->id);
    }

    public function testFindEnrollmentReturnsNullWhenNotFound(): void
    {
        $sdk = $this->sdk(new MockHandler([new Response(204)]));

        $this->assertNull($sdk->findEnrollment(1));
    }

    public function testGetStudentEnrollments(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([
            $this->enrollmentPayload(),
            $this->enrollmentPayload(['matricula_id' => 2, 'curso_id' => 21, 'status' => '3']),
        ])]));

        $enrollments = $sdk->getStudentEnrollments(10);

        $this->assertSame(['usuario_id' => '10'], $this->lastRequestQuery());
        $this->assertCount(2, $enrollments);
        $this->assertSame(EadPlataformaEnrollmentStatus::Cancelled, $enrollments[1]->status);
    }

    public function testCreateEnrollmentSendsMultipartForm(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([
            'id' => 1,
            'inicio' => '2021-10-11 00:00:00',
            'expira' => '2022-10-11 00:00:00',
            'suporte' => '2022-10-11 00:00:00',
            'curso_id' => 5,
            'aluno_id' => 55,
            'status' => 1,
            'emitir_certificado' => 1,
            'origem' => 6,
        ])]));

        $enrollment = $sdk->createEnrollment(new EadPlataformaEnrollmentRequest(
            courseId: 5,
            studentId: 55,
            expiresAt: new DateTimeImmutable('2022-10-11 00:00:00'),
            supportUntil: '2022-10-11 00:00:00'
        ));

        $this->assertSame('POST', $this->lastRequest()->getMethod());
        $this->assertSame(self::API_URL . 'enrollment', (string) $this->lastRequest()->getUri());
        $this->assertSame([
            'curso_id' => '5',
            'usuario_id' => '55',
            'expira' => '2022-10-11 00:00:00',
            'suporte' => '2022-10-11 00:00:00',
        ], $this->lastRequestForm());

        $this->assertSame(1, $enrollment->id);
        $this->assertSame(55, $enrollment->studentId);
        $this->assertSame(5, $enrollment->courseId);
        $this->assertSame(EadPlataformaEnrollmentOrigin::Api, $enrollment->origin);
        $this->assertSame('2021-10-11', $enrollment->startsAt?->format('Y-m-d'));
    }

    public function testCreateEnrollmentWithOnlyRequiredFields(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope(['id' => 1, 'curso_id' => 5, 'aluno_id' => 55])]));

        $sdk->createEnrollment(new EadPlataformaEnrollmentRequest(courseId: 5, studentId: 55));

        $this->assertSame(['curso_id' => '5', 'usuario_id' => '55'], $this->lastRequestForm());
    }

    public function testCreateEnrollmentConflict(): void
    {
        $sdk = $this->sdk(new MockHandler([
            $this->envelope(null, 409, 'Usuário já matriculado neste curso.'),
        ]));

        try {
            $sdk->createEnrollment(new EadPlataformaEnrollmentRequest(courseId: 5, studentId: 55));
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertTrue($exception->isConflict());
            $this->assertSame('Usuário já matriculado neste curso.', $exception->getMessage());
        }
    }

    public function testCancelEnrollmentKeepsExamsByDefault(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope(null)]));

        $sdk->cancelEnrollment(123);

        $this->assertSame('DELETE', $this->lastRequest()->getMethod());
        $this->assertSame(self::API_URL . 'enrollment/123/0', (string) $this->lastRequest()->getUri());
    }

    public function testCancelEnrollmentRemovingExams(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope(null)]));

        $sdk->cancelEnrollment(123, removeExams: true);

        $this->assertSame(self::API_URL . 'enrollment/123/1', (string) $this->lastRequest()->getUri());
    }

    public function testCancelEnrollmentNotFound(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope(['id'], 404, 'Not found')]));

        try {
            $sdk->cancelEnrollment(999);
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertTrue($exception->isNotFound());
            $this->assertSame(['id'], $exception->getInvalidFields());
        }
    }

    public function testCancelRejectsInvalidIdWithoutCallingTheApi(): void
    {
        $sdk = $this->sdk(new MockHandler([]));

        $this->expectException(ValidationException::class);

        $sdk->cancelEnrollment(0);
    }

    public function testRequestValidation(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('courseId must be greater than zero');

        new EadPlataformaEnrollmentRequest(courseId: 0, studentId: 1);
    }

    public function testRequestRejectsDateWithoutTime(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('expiresAt must be in the format Y-m-d H:i:s');

        (new EadPlataformaEnrollmentRequest(courseId: 1, studentId: 1, expiresAt: '2026-01-31'))->toArray();
    }

    /**
     * Payload no formato do spec (v1.5.0) para GET /api/1/enrollment.
     * A API mistura inteiros e strings numéricas; o SDK aceita os dois.
     *
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function enrollmentPayload(array $override = []): array
    {
        return array_merge([
            'matricula_id' => 1,
            'aluno_id' => 10,
            'aluno_nome' => 'Fulano',
            'aluno_email' => 'aluno@exemplo.com',
            'curso_id' => 20,
            'titulo_curso' => 'Nome do curso',
            'emitir_certificado' => 1,
            'cadastro' => '2026-01-01 00:00:01',
            'inicio' => '2026-01-01 00:00:01',
            'suporte' => '2027-01-01 00:00:00',
            'expira' => '2027-01-01 00:00:00',
            'status' => '1',
            'assinatura_id' => null,
            'cupom' => '',
            'origem' => '4',
            'grupo_id' => '123',
            'grupo_nome' => 'Nome grupo',
            'situacao' => 'Em progresso',
        ], $override);
    }
}
