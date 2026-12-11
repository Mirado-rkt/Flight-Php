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

        $orders = $this->members->ordersWithCounts($id);
        $member['orders'] = $orders;
        $member['active_orders'] = array_values(array_filter($orders, static function (array $order): bool {
            return $order['status'] === 'envoyee';
        }));

        return $member;
    }
}
