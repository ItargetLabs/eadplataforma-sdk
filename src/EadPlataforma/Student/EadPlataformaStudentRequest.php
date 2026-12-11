<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Student;

use DateTimeInterface;
use EadPlataformaSdk\Exception\ValidationException;
use EadPlataformaSdk\Support\Assert;
use EadPlataformaSdk\Support\Value;

/**
 * Corpo de POST /api/1/student.
 */
final class EadPlataformaStudentRequest
{
    /**
     * @param string|null $password Senha provisória (até 40 caracteres)
     * @param string|null $custom Informação adicional, visível só para admin ("personalizado")
     * @param string|null $notes Observação sobre o usuário, visível só para admin ("anotacoes")
     * @param bool|null $notify Envia e-mail ao usuário; sem $password, o e-mail traz a senha gerada pela plataforma
     */
    public function __construct(
        public readonly string $email,
        public readonly string $name,
        public readonly EadPlataformaUserType $type = EadPlataformaUserType::Student,
        public readonly EadPlataformaStudentStatus $status = EadPlataformaStudentStatus::Confirmed,
        public readonly ?int $permissionId = null,
        public readonly ?string $password = null,
        public readonly ?string $phone = null,
        public readonly DateTimeInterface|string|null $registeredAt = null,
        public readonly ?string $custom = null,
        public readonly ?string $notes = null,
        public readonly ?bool $notify = null
    ) {
        if (filter_var(trim($this->email), FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException('email is invalid');
        }

        Assert::maxLength('email', trim($this->email), 75);

        if (trim($this->name) === '') {
            throw new ValidationException('name is required');
        }

        Assert::maxLength('name', trim($this->name), 75);
        Assert::maxLength('password', $this->password, 40);
        Assert::maxLength('phone', $this->phone, 40);
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toArray(): array
    {
        return [
            'email' => trim($this->email),
            'nome' => trim($this->name),
            'tipo' => $this->type->value,
            'status' => $this->status->value,
            'permissao_id' => $this->permissionId,
            'senha' => $this->password,
            'telefone' => $this->phone,
            'data_cadastro' => Value::formatDate($this->registeredAt, 'Y-m-d H:i:s', 'registeredAt'),
            'personalizado' => $this->custom,
            'anotacoes' => $this->notes,
            'notificar' => $this->notify === null ? null : (int) $this->notify,
        ];
    }
}
