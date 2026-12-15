<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\BookModel;
use app\models\MemberModel;
use app\models\OrderLineModel;
use app\models\OrderModel;
use app\services\OrderService;
use Flight;

class CommandeControllerV1
{
    private function service(): OrderService
    {
        $db = Flight::db();
        return new OrderService($db, new OrderModel($db), new OrderLineModel($db), new BookModel($db), new MemberModel($db));
    }

    public function lister(): void
    {
        $publicReader = ['id' => 0, 'role' => 'administrateur'];
        $result = $this->service()->listForCurrentUser($publicReader, Flight::request()->query->getData());
        Reponse::ok(array_map([CommandePresenterV1::class, 'presenter'], $result['orders']));
    }

    public function lire(string $id): void
    {
        $publicReader = ['id' => 0, 'role' => 'administrateur'];
        $result = $this->service()->getDetailForUser((int) $id, $publicReader);
        if ($result['status'] !== 200) {
            Reponse::erreur($result['status'] === 403 ? 'Accès interdit.' : 'Commande introuvable.', $result['status']);
            return;
        }
        Reponse::ok(CommandePresenterV1::presenter($result['order']));
    }
}
