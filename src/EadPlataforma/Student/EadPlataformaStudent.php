<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Student;

use DateTimeImmutable;
use EadPlataformaSdk\Support\Value;

/**
 * Usuário retornado pela API (listagem ou cadastro).
 * Campos não mapeados continuam disponíveis em $raw.
 */
final class EadPlataformaStudent
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?EadPlataformaUserType $type,
        public readonly ?EadPlataformaStudentStatus $status,
        public readonly ?string $username = null,
        public readonly ?string $cpf = null,
        public readonly ?string $phone = null,
        public readonly ?string $birthDate = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?DateTimeImmutable $registeredAt = null,
        public readonly ?DateTimeImmutable $lastAccessAt = null,
        public readonly array $raw = []
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromApi(array $data): self
    {
        return new self(
            id: Value::int($data['aluno_id'] ?? $data['id'] ?? null) ?? 0,
            name: Value::string($data['nome'] ?? null) ?? '',
            email: Value::string($data['email'] ?? null) ?? '',
            type: EadPlataformaUserType::fromCode(Value::int($data['tipo'] ?? null)),
            status: EadPlataformaStudentStatus::fromCode(Value::int($data['status'] ?? null)),
            username: Value::string($data['username'] ?? null),
            cpf: Value::string($data['cpf'] ?? null),
            phone: Value::string($data['telefone'] ?? null),
            birthDate: Value::string($data['nascimento'] ?? null),
            city: Value::string($data['cidade'] ?? null),
            state: Value::string($data['uf'] ?? null),
            registeredAt: Value::dateTime($data['data_cadastro'] ?? null),
            lastAccessAt: Value::dateTime($data['ultimo_acesso'] ?? null),
            raw: self::withoutPassword($data)
        );
    }

    /**
     * A resposta de cadastro devolve a senha: não guardamos.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function withoutPassword(array $data): array
    {
        unset($data['senha']);

        return $data;
    }
}
