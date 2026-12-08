<?php

namespace app\controllers;

use app\models\LoanLineModel;
use app\models\LoanModel;
use app\services\LoanDetailService;
use Flight;

class LoanController
{
    public function show(string $id): void
    {
        $service = new LoanDetailService(
            new LoanModel(Flight::db()),
            new LoanLineModel(Flight::db())
        );
        $loan = $service->get((int) $id);
        if ($loan === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’emprunt demandé est introuvable.']);
            return;
        }

        Flight::render('loans/show', ['loan' => $loan]);
    }
}
