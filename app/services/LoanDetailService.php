<?php

namespace app\services;

use app\models\LoanLineModel;
use app\models\LoanModel;

/** Assemble les données nécessaires à la fiche complète d'un emprunt. */
class LoanDetailService
{
    private LoanModel $loans;
    private LoanLineModel $lines;

    public function __construct(LoanModel $loans, LoanLineModel $lines)
    {
        $this->loans = $loans;
        $this->lines = $lines;
    }

    public function get(int $id): ?array
    {
        $loan = $this->loans->findDetail($id);
        if ($loan === null) {
            return null;
        }

        $loan['lines'] = $this->lines->forLoan($id);
        $loan['copy_count'] = count($loan['lines']);
        $loan['returned_count'] = count(array_filter($loan['lines'], static function (array $line): bool {
            return !empty($line['returned_at']);
        }));

        return $loan;
    }
}
