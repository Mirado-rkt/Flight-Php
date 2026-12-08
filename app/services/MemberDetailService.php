<?php

namespace app\services;

use app\models\MemberModel;

/** Assemble les données nécessaires à la fiche détaillée d'un adhérent. */
class MemberDetailService
{
    private MemberModel $members;

    public function __construct(MemberModel $members)
    {
        $this->members = $members;
    }

    public function get(int $id): ?array
    {
        $member = $this->members->findById($id);
        if ($member === null) {
            return null;
        }

        $loans = $this->members->loansWithCounts($id);
        $member['loans'] = $loans;
        $member['active_loans'] = array_values(array_filter($loans, static function (array $loan): bool {
            return $loan['status'] === 'ouvert';
        }));

        return $member;
    }
}
