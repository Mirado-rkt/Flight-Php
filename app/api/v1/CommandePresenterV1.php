<?php

namespace app\api\v1;

class CommandePresenterV1
{
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client' => trim(($commande['first_name'] ?? '') . ' ' . ($commande['last_name'] ?? '')),
            'montant' => (float) $commande['total_amount'],
            'statut' => $commande['status'],
            'date_cmd' => $commande['ordered_at'],
        ];
    }
}
