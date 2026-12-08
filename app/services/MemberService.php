<?php

namespace app\services;

use app\models\MemberModel;

class MemberService
{
    private MemberModel $members;
    private int $pageSize;

    public function __construct(MemberModel $members, int $pageSize = 10)
    {
        $this->members = $members;
        $this->pageSize = max(1, min($pageSize, 50));
    }

    /** Prépare les adhérents, le nombre de pages et l'état de pagination. */
    public function listMembers(string $search = '', int $page = 1): array
    {
        $search = trim($search);
        $total = $this->members->countSearchResults($search);
        $totalPages = max(1, (int) ceil($total / $this->pageSize));
        $page = max(1, min($page, $totalPages));

        return [
            'items' => $this->members->search($search, $this->pageSize, ($page - 1) * $this->pageSize),
            'search' => $search,
            'page' => $page,
            'pageSize' => $this->pageSize,
            'total' => $total,
            'totalPages' => $totalPages,
        ];
    }
}
