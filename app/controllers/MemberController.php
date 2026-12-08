<?php

namespace app\controllers;

use app\models\MemberModel;
use app\services\MemberDetailService;
use Flight;

class MemberController
{
    public function show(string $id): void
    {
        $member = (new MemberDetailService(new MemberModel(Flight::db())))->get((int) $id);
        if ($member === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’adhérent demandé est introuvable.']);
            return;
        }

        Flight::render('members/show', ['member' => $member]);
    }
}
