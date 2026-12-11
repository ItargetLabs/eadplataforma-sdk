<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Enrollment;

use EadPlataformaSdk\EadPlataformaBaseClient;
use EadPlataformaSdk\Support\Assert;

final class EadPlataformaEnrollmentClient extends EadPlataformaBaseClient
{
    /**
     * GET /api/1/enrollment
     *
     * @return list<EadPlataformaEnrollment>
     */
    public function search(EadPlataformaEnrollmentFilter $filter): array
    {
        return array_map(
            static fn (array $item): EadPlataformaEnrollment => EadPlataformaEnrollment::fromApi($item),
            $this->extractList($this->get('enrollment', $filter->toQuery()))
        );
    }

    /**
     * A API não tem GET por id: filtra a listagem por ?id=.
     */
    public function findById(int $id): ?EadPlataformaEnrollment
    {
        foreach ($this->search(new EadPlataformaEnrollmentFilter(id: $id)) as $enrollment) {
            if ($enrollment->id === $id) {
                return $enrollment;
            }
        }

        return null;
    }

    /**
     * POST /api/1/enrollment
     *
     * Aluno já matriculado no curso: ApiException com isConflict() === true (HTTP 409).
     */
    public function create(EadPlataformaEnrollmentRequest $request): EadPlataformaEnrollment
    {
        return EadPlataformaEnrollment::fromApi($this->extractItem($this->postForm('enrollment', $request->toArray())));
    }

    /**
     * DELETE /api/1/enrollment/{id}/{removeExams}
     *
     * @param bool $removeExams Remove também as provas/exames feitos pelo aluno
     */
    public function cancel(int $id, bool $removeExams = false): void
    {
        Assert::positive('id', $id);

        $this->delete(sprintf('enrollment/%d/%d', $id, (int) $removeExams));
    }
}
