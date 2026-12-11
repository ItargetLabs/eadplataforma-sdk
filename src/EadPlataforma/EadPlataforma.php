<?php

declare(strict_types=1);

namespace EadPlataformaSdk;

use EadPlataformaSdk\Enrollment\EadPlataformaEnrollment;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentClient;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentFilter;
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentRequest;
use EadPlataformaSdk\Student\EadPlataformaStudent;
use EadPlataformaSdk\Student\EadPlataformaStudentClient;
use EadPlataformaSdk\Student\EadPlataformaStudentFilter;
use EadPlataformaSdk\Student\EadPlataformaStudentRequest;
use GuzzleHttp\Client;
use Psr\Log\LoggerInterface;

/**
 * Ponto de entrada do SDK: cada método delega para o client do recurso.
 */
final class EadPlataforma
{
    public function __construct(
        private readonly Store $store,
        private readonly ?Client $httpClient = null,
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    // ---- Alunos -------------------------------------------------------------

    /**
     * @return list<EadPlataformaStudent>
     */
    public function searchStudents(EadPlataformaStudentFilter $filter): array
    {
        return $this->client(EadPlataformaStudentClient::class)->search($filter);
    }

    public function findStudent(int $id): ?EadPlataformaStudent
    {
        return $this->client(EadPlataformaStudentClient::class)->findById($id);
    }

    public function findStudentByEmail(string $email): ?EadPlataformaStudent
    {
        return $this->client(EadPlataformaStudentClient::class)->findByEmail($email);
    }

    public function findStudentByCpf(string $cpf): ?EadPlataformaStudent
    {
        return $this->client(EadPlataformaStudentClient::class)->findByCpf($cpf);
    }

    public function createStudent(EadPlataformaStudentRequest $request): EadPlataformaStudent
    {
        return $this->client(EadPlataformaStudentClient::class)->create($request);
    }

    public function deleteStudent(int $id): void
    {
        $this->client(EadPlataformaStudentClient::class)->remove($id);
    }

    // ---- Matrículas ---------------------------------------------------------

    /**
     * @return list<EadPlataformaEnrollment>
     */
    public function searchEnrollments(EadPlataformaEnrollmentFilter $filter): array
    {
        return $this->client(EadPlataformaEnrollmentClient::class)->search($filter);
    }

    public function findEnrollment(int $id): ?EadPlataformaEnrollment
    {
        return $this->client(EadPlataformaEnrollmentClient::class)->findById($id);
    }

    /**
     * @return list<EadPlataformaEnrollment>
     */
    public function getStudentEnrollments(int $studentId): array
    {
        return $this->searchEnrollments(new EadPlataformaEnrollmentFilter(studentId: $studentId));
    }

    public function createEnrollment(EadPlataformaEnrollmentRequest $request): EadPlataformaEnrollment
    {
        return $this->client(EadPlataformaEnrollmentClient::class)->create($request);
    }

    public function cancelEnrollment(int $id, bool $removeExams = false): void
    {
        $this->client(EadPlataformaEnrollmentClient::class)->cancel($id, $removeExams);
    }

    // ---- Infra --------------------------------------------------------------

    public function getStore(): Store
    {
        return $this->store;
    }

    /**
     * Instancia um client de recurso com a mesma Store, HTTP client e logger do SDK.
     *
     * @template T of EadPlataformaBaseClient
     * @param class-string<T> $clientClass
     * @return T
     */
    private function client(string $clientClass): EadPlataformaBaseClient
    {
        return new $clientClass($this->store, $this->httpClient, $this->logger);
    }
}
