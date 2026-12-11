# SDK PHP EAD Plataforma

SDK PHP para integração com a [API da EAD Plataforma](https://eadplataforma.com/docs/api) (referência v1.5.0).

## Funcionalidades

- **Alunos**: buscar por id, e-mail, CPF, status e período de cadastro; cadastrar; excluir
- **Matrículas**: consultar (por id, aluno, curso, grupo, assinatura, cupom, datas); cadastrar; cancelar
- Erros tipados (`ValidationException`, `ApiException`, `TransportException`)
- Log opcional via PSR-3 (`LoggerInterface`)

## Requisitos

- PHP 8.1 ou superior
- Composer
- Docker (opcional, para desenvolvimento)

## Instalação

```bash
composer require devsitarget/sdk-eadplataforma-php
```

## Configuração

O token fica no painel da plataforma e é enviado no header `x-auth-token`.
A URL é o endereço HTTPS da sua plataforma, **sem** o caminho da API (domínios personalizados são aceitos).
A EAD Plataforma não tem ambiente sandbox.

```php
use EadPlataformaSdk\EadPlataforma;
use EadPlataformaSdk\Environment;
use EadPlataformaSdk\Store;

$sdk = new EadPlataforma(
    new Store('SEU_TOKEN', Environment::fromUrl('https://seu-subdominio.eadplataforma.app'))
);

// ou Environment::fromSubdomain('seu-subdominio')
```

## Alunos

### Buscar

Todos os filtros são opcionais e podem ser combinados.

```php
use EadPlataformaSdk\Student\EadPlataformaStudentFilter;
use EadPlataformaSdk\Student\EadPlataformaStudentStatus;
use EadPlataformaSdk\Support\Pagination;

$students = $sdk->searchStudents(new EadPlataformaStudentFilter(
    status: EadPlataformaStudentStatus::Confirmed,
    registeredFrom: '2026-01-01',          // yyyy-mm-dd ou DateTimeInterface
    registeredUntil: new DateTime('2026-01-31'),
    pagination: new Pagination(limit: 100, offset: 0),
));

foreach ($students as $student) {
    echo $student->id, ' ', $student->name, ' ', $student->email, PHP_EOL;
}

// Atalhos: retornam o aluno ou null
$student = $sdk->findStudent(123);
$student = $sdk->findStudentByEmail('aluno@exemplo.com');
$student = $sdk->findStudentByCpf('222.222.222-22');   // com ou sem máscara
```

Campos do `EadPlataformaStudent`: `id`, `name`, `email`, `type` (`EadPlataformaUserType`), `status` (`EadPlataformaStudentStatus`), `username`, `cpf`,
`phone`, `birthDate`, `city`, `state`, `registeredAt`, `lastAccessAt`. Os demais campos da API ficam em `$student->raw`.

### Cadastrar

```php
use EadPlataformaSdk\Student\EadPlataformaStudentRequest;

$student = $sdk->createStudent(new EadPlataformaStudentRequest(
    email: 'aluno@exemplo.com',
    name: 'Nome do aluno',
    // type: EadPlataformaUserType::Student e status: EadPlataformaStudentStatus::Confirmed são o padrão
    password: 'senha-provisoria',   // opcional
    phone: '(88)88888-8888',        // opcional
    notify: true,                   // envia e-mail ao aluno
));

echo $student->id;
```

Se o e-mail já estiver cadastrado, a API responde 409: `ApiException` com `isConflict()` verdadeiro.
Para "buscar ou cadastrar", consulte antes com `findStudentByEmail()`.

Outros campos opcionais: `permissionId`, `registeredAt`, `custom` (`personalizado`) e `notes` (`anotacoes`).

Sem `password`, a plataforma gera uma senha aleatória e não a devolve na resposta da API (só o hash).
Para o aluno receber essa senha por e-mail, cadastre com `notify: true`; sem notificação, ele precisa
usar "Esqueci minha senha".

### Excluir

```php
$sdk->deleteStudent(1388); // id inexistente: ApiException com isNotFound()
```

## Matrículas

### Consultar

```php
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentFilter;

$enrollment  = $sdk->findEnrollment(123);              // ou null
$enrollments = $sdk->getStudentEnrollments(10);        // todas as matrículas do aluno

$enrollments = $sdk->searchEnrollments(new EadPlataformaEnrollmentFilter(
    studentId: 10,
    courseId: 20,
    // groupId, subscriptionId, coupon, accessStartFrom, accessStartUntil, registeredFrom, pagination
));

foreach ($enrollments as $enrollment) {
    if ($enrollment->isActive()) {
        echo $enrollment->courseTitle, ' expira em ', $enrollment->expiresAt?->format('d/m/Y'), PHP_EOL;
    }
}
```

`status` é um `EadPlataformaEnrollmentStatus` (`Active`, `Suspended`, `Cancelled`, `Expired`) e `origin` é um `EadPlataformaEnrollmentOrigin`.

### Cadastrar

```php
use EadPlataformaSdk\Enrollment\EadPlataformaEnrollmentRequest;
use EadPlataformaSdk\Exception\ApiException;

try {
    $enrollment = $sdk->createEnrollment(new EadPlataformaEnrollmentRequest(
        courseId: 20,
        studentId: 10,
        expiresAt: new DateTime('+1 year'),     // opcional (Y-m-d H:i:s)
        supportUntil: '2027-12-31 23:59:59',    // opcional
    ));
} catch (ApiException $e) {
    if ($e->isConflict()) {
        // aluno já matriculado neste curso
    }
}
```

### Cancelar

```php
$sdk->cancelEnrollment(123);                     // mantém as provas do aluno
$sdk->cancelEnrollment(123, removeExams: true);  // remove também as provas
```

## Tratamento de erros

Todas as exceções estendem `EadPlataformaSdk\Exception\EadPlataformaException`.

| Exceção | Quando |
|---|---|
| `ValidationException` | dados inválidos detectados antes de chamar a API |
| `ApiException` | a API respondeu com erro |
| `TransportException` | falha de rede: timeout, DNS, TLS |

`ApiException` oferece `getStatusCode()`, `getBody()`, `getRawBody()`, `getInvalidFields()` (campos rejeitados em 404/406)
e os atalhos `isUnauthorized()` (401), `isNotFound()` (404), `isConflict()` (409) e `isRateLimited()` (429).
Em 429, espere e tente de novo com intervalos crescentes, como recomenda a documentação.

## Docker

```bash
make setup-env  # cria o .env a partir do env.example
make build      # constrói a imagem
make up         # sobe o container (carrega o .env)
make install    # composer install
make test       # testes unitários
make test-integration  # consultas na API real (usa o .env)
make phpstan    # análise estática (nível 8)
make cs-check   # PSR-12
make shell      # shell no container
make down       # remove o container
```

`make help` lista todos os comandos.

## Testes

- `tests/Unit`: sem rede; usam o `MockHandler` do Guzzle (veja `SdkTestCase`)
- `tests/Integration`: só consultas na API real, usando o `.env` (`make test-integration`). São pulados se o `.env` não estiver configurado.

## Estrutura

```
src/EadPlataforma/
├── EadPlataforma.php            # Facade: ponto de entrada do SDK
├── EadPlataformaBaseClient.php  # HTTP, x-auth-token, envelope e erros
├── Environment.php              # URL da plataforma
├── Store.php                    # token + Environment
├── Exception/                   # hierarquia de exceções
├── Support/                     # Pagination e conversão de valores
├── Student/                     # EadPlataformaStudentClient, …Filter, …Request, …Status, EadPlataformaUserType, EadPlataformaStudent
└── Enrollment/                  # EadPlataformaEnrollmentClient, …Filter, …Request, …Status, …Origin, EadPlataformaEnrollment
```

## Padrões de código

- `declare(strict_types=1)` em todos os arquivos e classes `final` por padrão
- PSR-12, PHPStan nível 8
- Código e mensagens de exceção em inglês; documentação em português

## Licença

MIT
