<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Student;

use EadPlataformaSdk\EadPlataformaBaseClient;
use EadPlataformaSdk\Exception\ValidationException;
use EadPlataformaSdk\Support\Assert;

final class EadPlataformaStudentClient extends EadPlataformaBaseClient
{
    /**
     * GET /api/1/student
     *
     * @return list<EadPlataformaStudent>
     */
    public function search(EadPlataformaStudentFilter $filter): array
    {
        return array_map(
            static fn (array $item): EadPlataformaStudent => EadPlataformaStudent::fromApi($item),
            $this->extractList($this->get('student', $filter->toQuery()))
        );
    }

    /**
     * A API não tem GET por id: filtra a listagem por ?id=.
     */
    public function findById(int $id): ?EadPlataformaStudent
    {
        return $this->first(
            new EadPlataformaStudentFilter(id: $id),
            static fn (EadPlataformaStudent $student): bool => $student->id === $id
        );
    }

    public function findByEmail(string $email): ?EadPlataformaStudent
    {
        if (trim($email) === '') {
            throw new ValidationException('email is required');
        }

        $email = strtolower(trim($email));

        return $this->first(
            new EadPlataformaStudentFilter(email: $email),
            static fn (EadPlataformaStudent $student): bool => strtolower($student->email) === $email
        );
    }

    public function findByCpf(string $cpf): ?EadPlataformaStudent
    {
        $digits = self::digits($cpf);

        return $this->first(
            new EadPlataformaStudentFilter(cpf: $cpf),
            static fn (EadPlataformaStudent $student): bool => self::digits((string) $student->cpf) === $digits
        );
    }

    /**
     * POST /api/1/student
     *
     * Sem password, a plataforma gera uma senha aleatória: a resposta traz só o hash
     * (removido de $raw) e o aluno recebe a senha por e-mail apenas com notify: true.
     *
     * E-mail já cadastrado: ApiException com isConflict() === true (HTTP 409,
     * "Email já cadastrado.", getInvalidFields() === ['email']).
     */
    public function create(EadPlataformaStudentRequest $request): EadPlataformaStudent
    {
        return EadPlataformaStudent::fromApi($this->extractItem($this->postForm('student', $request->toArray())));
    }

    /**
     * DELETE /api/1/student/{id}
     *
     * Exclui o usuário da plataforma. Id inexistente: ApiException com isNotFound() === true.
     */
    public function remove(int $id): void
    {
        Assert::positive('id', $id);

        $this->delete(sprintf('student/%d', $id));
    }

    /**
     * Confere o resultado em vez de confiar no primeiro item: se a API
     * ignorar o filtro, não devolvemos o aluno errado.
     *
     * @param callable(EadPlataformaStudent): bool $matches
     */
    private function first(EadPlataformaStudentFilter $filter, callable $matches): ?EadPlataformaStudent
    {
        foreach ($this->search($filter) as $student) {
            if ($matches($student)) {
                return $student;
            }
        }

        return null;
    }

    private static function digits(string $value): string
    {
        return (string) preg_replace('/\D/', '', $value);
    }
}
