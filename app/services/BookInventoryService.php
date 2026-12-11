<?php

namespace app\services;

use app\models\BookModel;
use app\models\CopyModel;
use PDO;
use Throwable;

class BookInventoryService
{
    private PDO $db;
    private BookModel $books;
    private CopyModel $copies;

    public function __construct(PDO $db, BookModel $books, CopyModel $copies)
    {
        $this->db = $db;
        $this->books = $books;
        $this->copies = $copies;
    }

    public function setTotal(int $bookId, $rawTotal): array
    {
        $total = filter_var($rawTotal, FILTER_VALIDATE_INT);
        if ($total === false || $total < 0 || $total > 10000) {
            return ['ok' => false, 'message' => 'Le nombre total doit être un entier entre 0 et 10 000.'];
        }
        if ($this->books->findById($bookId) === null) {
            return ['ok' => false, 'missing' => true, 'message' => 'Le livre demandé est introuvable.'];
        }

        $this->db->beginTransaction();
        try {
            $this->copies->setTotalForBook($bookId, (int) $total);
            $this->db->commit();
            return ['ok' => true, 'message' => 'Le stock d’exemplaires a été mis à jour.'];
        } catch (\DomainException $exception) {
            $this->db->rollBack();
            return ['ok' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            throw $exception;
        }
    }
}
