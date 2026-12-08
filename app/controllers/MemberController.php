<?php

namespace app\controllers;

use app\models\MemberModel;
use app\services\MemberService;
use Flight;

class MemberController
{
    public function index(): void
    {
        $request = Flight::request();
        $search = $request->query->q;
        $page = filter_var($request->query->page, FILTER_VALIDATE_INT);

        $service = new MemberService(new MemberModel(Flight::db()));
        $data = $service->listMembers(
            is_string($search) ? $search : '',
            $page !== false && $page !== null ? $page : 1
        );

        Flight::render('members/index', $data);
    }
}
