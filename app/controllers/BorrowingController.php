<?php

namespace app\controllers;

use app\models\BookModel;
use app\models\LoanLineModel;
use app\models\LoanModel;
use app\models\MemberModel;
use app\models\UserModel;
use app\services\BorrowingService;
use app\services\CsrfService;
use app\services\Flash;
use Flight;
use Throwable;

class BorrowingController
{
    private function service(): BorrowingService
    {
        $db = Flight::db();
        return new BorrowingService(
            $db,
            new UserModel($db),
            new MemberModel($db),
            new BookModel($db),
            new LoanModel($db),
            new LoanLineModel($db)
        );
    }

    public function index(): void
    {
        try {
            $data = $this->service()->getMyLoans((int) $_SESSION['user']['id']);
            $error = null;
        } catch (Throwable $exception) {
            $data = ['member' => null, 'loans' => []];
            $error = $exception->getMessage();
        }

        Flight::render('users/space', [
            'member' => $data['member'],
            'loans' => $data['loans'],
            'csrf' => CsrfService::token(),
            'success' => Flash::pull('success'),
            'error' => Flash::pull('error') ?? $error,
        ]);
    }

    public function borrow(string $bookId): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $copyId = filter_var($_POST['copy_id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if ($copyId === false || $copyId < 1) {
                throw new \RuntimeException('Choisissez un exemplaire disponible.');
            }
            $this->service()->borrow((int) $_SESSION['user']['id'], (int) $bookId, (int) $copyId);
            Flash::set('success', 'Votre emprunt a été enregistré. Échéance : ' . date('d/m/Y', strtotime('+14 days')) . '.');
            Flight::redirect('/mon-espace');
        } catch (Throwable $exception) {
            Flash::set('error', $exception->getMessage());
            Flight::redirect('/livres/' . (int) $bookId);
        }
    }

    public function returnLoan(string $loanId): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        try {
            $returned = $this->service()->returnLoan((int) $_SESSION['user']['id'], (int) $loanId);
            if (!$returned) {
                Flash::set('error', 'Cet emprunt ne vous appartient pas ou ne contient plus d’exemplaire à retourner.');
            } else {
                Flash::set('success', 'Le retour de vos exemplaires a été enregistré.');
            }
        } catch (Throwable $exception) {
            Flash::set('error', $exception->getMessage());
        }
        Flight::redirect('/mon-espace');
    }
}
