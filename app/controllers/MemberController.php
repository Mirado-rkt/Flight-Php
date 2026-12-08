<?php

namespace app\controllers;

use app\models\MemberModel;
use app\services\MemberDetailService;
use app\services\MemberService;
use app\services\Flash;
use app\services\CsrfService;
use Flight;

class MemberController
{
    public function show(string $id): void
    {
        $member = (new MemberDetailService(new MemberModel(Flight::db())))->get((int)$id);
        if ($member === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’adhérent demandé est introuvable.']);
            return;
        }

        Flight::render('members/show', [
            'member' => $member,
            'success' => Flash::pull('success'),
            'csrf' => CsrfService::token(),
        ]);
    }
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
