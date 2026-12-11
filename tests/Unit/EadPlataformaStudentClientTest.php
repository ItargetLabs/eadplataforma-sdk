<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Unit;

use DateTimeImmutable;
use EadPlataformaSdk\Exception\ApiException;
use EadPlataformaSdk\Exception\ValidationException;
use EadPlataformaSdk\Student\EadPlataformaStudentFilter;
use EadPlataformaSdk\Student\EadPlataformaStudentRequest;
use EadPlataformaSdk\Student\EadPlataformaStudentStatus;
use EadPlataformaSdk\Student\EadPlataformaUserType;
use EadPlataformaSdk\Support\Pagination;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

final class EadPlataformaStudentClientTest extends SdkTestCase
{
    public function testSearchSendsAllFiltersAndMapsStudents(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([$this->studentPayload()])]));

        $students = $sdk->searchStudents(new EadPlataformaStudentFilter(
            email: ' aluno@exemplo.com ',
            cpf: '222.222.222-22',
            status: EadPlataformaStudentStatus::Confirmed,
            registeredFrom: new DateTimeImmutable('2026-01-01'),
            registeredUntil: '2026-01-31',
            pagination: new Pagination(limit: 50, offset: 100)
        ));

        $this->assertSame('GET', $this->lastRequest()->getMethod());
        $this->assertStringStartsWith(self::API_URL . 'student?', (string) $this->lastRequest()->getUri());
        $this->assertSame([
            'email' => 'aluno@exemplo.com',
            'cpf' => '222.222.222-22',
            'status' => '1',
            'data_inicio' => '2026-01-01',
            'data_fim' => '2026-01-31',
            'limit' => '50',
            'offset' => '100',
        ], $this->lastRequestQuery());

        $this->assertCount(1, $students);
        $student = $students[0];
        $this->assertSame(12, $student->id);
        $this->assertSame('Fulano de Tal', $student->name);
        $this->assertSame('aluno@exemplo.com', $student->email);
        $this->assertSame(EadPlataformaUserType::Student, $student->type);
        $this->assertSame(EadPlataformaStudentStatus::Confirmed, $student->status);
        $this->assertSame('222.222.222-22', $student->cpf);
        $this->assertSame('2019-01-01 09:00:00', $student->registeredAt?->format('Y-m-d H:i:s'));
        $this->assertNull($student->phone);
        $this->assertSame('SP', $student->raw['profissao']);
    }

    public function testSearchWithoutResultsReturnsEmptyList(): void
    {
        $sdk = $this->sdk(new MockHandler([new Response(204)]));

        $this->assertSame([], $sdk->searchStudents(new EadPlataformaStudentFilter()));
        $this->assertSame('', $this->lastRequest()->getUri()->getQuery());
    }

    public function testFindStudentById(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([$this->studentPayload()])]));

        $student = $sdk->findStudent(12);

        $this->assertSame(['id' => '12'], $this->lastRequestQuery());
        $this->assertSame(12, $student?->id);
    }

    public function testFindIgnoresRecordsThatDoNotMatch(): void
    {
        // Se a API ignorar o filtro e devolver outros alunos, não retornamos o primeiro.
        $sdk = $this->sdk(new MockHandler([$this->envelope([$this->studentPayload(['aluno_id' => 99])])]));

        $this->assertNull($sdk->findStudent(12));
    }

    public function testFindStudentByEmailIsCaseInsensitive(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([$this->studentPayload()])]));

        $student = $sdk->findStudentByEmail('Aluno@Exemplo.com');

        $this->assertSame(['email' => 'aluno@exemplo.com'], $this->lastRequestQuery());
        $this->assertSame(12, $student?->id);
    }

    public function testFindStudentByCpfIgnoresMask(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([$this->studentPayload()])]));

        $student = $sdk->findStudentByCpf('22222222222');

        $this->assertSame(['cpf' => '22222222222'], $this->lastRequestQuery());
        $this->assertSame(12, $student?->id);
    }

    public function testFindReturnsNullWhenNotFound(): void
    {
        $sdk = $this->sdk(new MockHandler([new Response(204)]));

        $this->assertNull($sdk->findStudentByEmail('ninguem@exemplo.com'));
    }

    public function testCreateStudentSendsMultipartForm(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope([
            'aluno_id' => 55,
            'nome' => 'Fulano de Tal',
            'email' => 'aluno@exemplo.com',
            'senha' => 'segredo',
            'tipo' => 1,
            'status' => 1,
        ])]));

        $student = $sdk->createStudent(new EadPlataformaStudentRequest(
            email: 'aluno@exemplo.com',
            name: 'Fulano de Tal',
            password: 'segredo',
            phone: '(88)88888-8888',
            notify: true
        ));

        $this->assertSame('POST', $this->lastRequest()->getMethod());
        $this->assertSame(self::API_URL . 'student', (string) $this->lastRequest()->getUri());
        $this->assertSame([
            'email' => 'aluno@exemplo.com',
            'nome' => 'Fulano de Tal',
            'tipo' => '1',
            'status' => '1',
            'senha' => 'segredo',
            'telefone' => '(88)88888-8888',
            'notificar' => '1',
        ], $this->lastRequestForm());

        $this->assertSame(55, $student->id);
        $this->assertArrayNotHasKey('senha', $student->raw);
    }

    public function testCreateStudentWithDuplicatedEmail(): void
    {
        // Resposta real da API (não documentada no spec v1.5.0).
        $sdk = $this->sdk(new MockHandler([
            new Response(409, [], '{"http_status":409,"message":"Email j\\u00e1 cadastrado.","data":["email"]}'),
        ]));

        try {
            $sdk->createStudent(new EadPlataformaStudentRequest(email: 'aluno@exemplo.com', name: 'Fulano'));
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertTrue($exception->isConflict());
            $this->assertSame('Email já cadastrado. (fields: email)', $exception->getMessage());
            $this->assertSame(['email'], $exception->getInvalidFields());
        }
    }

    public function testDeleteStudent(): void
    {
        $sdk = $this->sdk(new MockHandler([$this->envelope(null)]));

        $sdk->deleteStudent(1388);

        $this->assertSame('DELETE', $this->lastRequest()->getMethod());
        $this->assertSame(self::API_URL . 'student/1388', (string) $this->lastRequest()->getUri());
    }

    public function testDeleteStudentNotFound(): void
    {
        $sdk = $this->sdk(new MockHandler([
            new Response(404, [], '{"http_status":404,"message":"Not found","data":["id"]}'),
        ]));

        try {
            $sdk->deleteStudent(999);
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertTrue($exception->isNotFound());
        }
    }

    public function testDeleteStudentRejectsInvalidIdWithoutCallingTheApi(): void
    {
        $sdk = $this->sdk(new MockHandler([]));

        $this->expectException(ValidationException::class);

        $sdk->deleteStudent(0);
    }

    public function testCreateStudentWithAllOptionalFields(): void
    {
        $request = new EadPlataformaStudentRequest(
            email: 'prof@exemplo.com',
            name: 'Professora',
            type: EadPlataformaUserType::Teacher,
            status: EadPlataformaStudentStatus::AwaitingConfirmation,
            permissionId: 3,
            registeredAt: new DateTimeImmutable('2026-02-01 10:00:00'),
            custom: 'extra',
            notes: 'obs',
            notify: false
        );

        $this->assertSame([
            'email' => 'prof@exemplo.com',
            'nome' => 'Professora',
            'tipo' => 3,
            'status' => 0,
            'permissao_id' => 3,
            'senha' => null,
            'telefone' => null,
            'data_cadastro' => '2026-02-01 10:00:00',
            'personalizado' => 'extra',
            'anotacoes' => 'obs',
            'notificar' => 0,
        ], $request->toArray());
    }

    /**
     * @param array<string, mixed> $args
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidRequests')]
    public function testStudentRequestValidation(array $args, string $message): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($message);

        new EadPlataformaStudentRequest(...$args);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidRequests(): array
    {
        return [
            'invalid email' => [['email' => 'x', 'name' => 'A'], 'email is invalid'],
            'empty name' => [['email' => 'a@b.com', 'name' => ' '], 'name is required'],
            'long name' => [['email' => 'a@b.com', 'name' => str_repeat('a', 76)], 'name must have at most 75'],
            'long password' => [
                ['email' => 'a@b.com', 'name' => 'A', 'password' => str_repeat('a', 41)],
                'password must have at most 40',
            ],
        ];
    }

    public function testFilterValidation(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('cpf must have 11 digits');

        new EadPlataformaStudentFilter(cpf: '123');
    }

    public function testFilterRejectsBadDateFormat(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('registeredFrom must be in the format Y-m-d');

        (new EadPlataformaStudentFilter(registeredFrom: '31/01/2026'))->toQuery();
    }

    /**
     * Payload no formato do spec (v1.5.0) para GET /api/1/student.
     *
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function studentPayload(array $override = []): array
    {
        return array_merge([
            'aluno_id' => 12,
            'nome' => 'Fulano de Tal',
            'email' => 'aluno@exemplo.com',
            'username' => 'fulano',
            'tipo' => 1,
            'data_cadastro' => '2019-01-01 09:00:00',
            'status' => 1,
            'cpf' => '222.222.222-22',
            'profissao' => 'SP',
            'telefone' => '',
            'ultimo_acesso' => '0000-00-00 00:00:00',
        ], $override);
    }
}
