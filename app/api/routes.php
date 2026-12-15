<?php

use app\api\v1\CommandeControllerV1;

$commandeV1 = new CommandeControllerV1();

Flight::group('/api/v1', function () use ($commandeV1) {
    Flight::route('GET /commandes', [$commandeV1, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [$commandeV1, 'lire']);
    Flight::route('POST /commandes', [$commandeV1, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [$commandeV1, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [$commandeV1, 'supprimer']);
});
