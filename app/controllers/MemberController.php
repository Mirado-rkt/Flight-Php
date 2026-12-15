<?php

namespace app\controllers;

use app\models\MemberModel;
use app\services\AuditService;
use app\services\MemberDetailService;
use app\services\MemberService;
use app\services\Flash;
use app\services\CsrfService;
use Flight;

class MemberController
{
    public function create(): void
    {
        Flight::render('members/create', [
            'data' => ['registered_on' => date('Y-m-d'), 'is_active' => 1],
            'errors' => [],
            'csrf' => CsrfService::token(),
        ]);
    }

    public function store(): void
    {
        if (!$this->validateCsrf()) { return; }

        $result = (new MemberService(new MemberModel(Flight::db())))->create($_POST);
        if ($result['errors'] === []) {
            Flash::set('success', 'L’adhérent a été créé avec succès.');
            Flight::redirect('/adherents/' . $result['id']);
            return;
        }

        Flight::response()->status(422);
        Flight::render('members/create', [
            'data' => $result['data'],
            'errors' => $result['errors'],
            'csrf' => CsrfService::token(),
        ]);
    }

    public function edit(string $id): void
    {
        $member = (new MemberModel(Flight::db()))->findById((int) $id);
        if ($member === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’adhérent demandé est introuvable.']);
            return;
        }

        Flight::render('members/edit', [
            'member' => $member,
            'data' => $member,
            'errors' => [],
            'csrf' => CsrfService::token(),
        ]);
    }

    public function update(string $id): void
    {
        if (!$this->validateCsrf()) { return; }

        $id = (int) $id;
        $members = new MemberModel(Flight::db());
        $member = $members->findById($id);
        if ($member === null) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’adhérent demandé est introuvable.']);
            return;
        }

        $result = (new MemberService($members))->update($id, $_POST);
        if ($result['errors'] === []) {
            Flash::set('success', 'Les modifications de l’adhérent ont été enregistrées.');
            Flight::redirect('/adherents/' . $id);
            return;
        }

        Flight::response()->status(422);
        Flight::render('members/edit', [
            'member' => $member,
            'data' => array_merge($member, $result['data']),
            'errors' => $result['errors'],
            'csrf' => CsrfService::token(),
        ]);
    }

    public function delete(string $id): void
    {
        if (!$this->validateCsrf()) { return; }

        if (!(new MemberService(new MemberModel(Flight::db())))->delete((int) $id)) {
            Flight::response()->status(404);
            Flight::render('errors/404', ['message' => 'L’adhérent demandé est introuvable.']);
            return;
        }

        AuditService::recordFromSession(Flight::db(), 'soft_delete', 'member', (int) $id, 'Archivage du client #' . (int) $id);
        Flash::set('success', 'L’adhérent a été archivé.');
        Flight::redirect('/members');
    }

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
        $statusRaw = $request->query->status;
        $isActive = ($statusRaw === '0' || $statusRaw === '1') ? (int) $statusRaw : null;
        $sort = $request->query->sort;
        $dir = $request->query->dir;

        $service = new MemberService(new MemberModel(Flight::db()));
        $data = $service->listMembers(
            is_string($search) ? $search : '',
            $page !== false && $page !== null ? $page : 1,
            $isActive,
            is_string($sort) ? $sort : 'last_name',
            is_string($dir) ? $dir : 'asc'
        );

        $data['success'] = Flash::pull('success');
        Flight::render('members/index', $data);
    }

    private function validateCsrf(): bool
    {
        if (CsrfService::isValid($_POST['_csrf'] ?? null)) {
            return true;
        }
        Flight::response()->status(403);
        Flight::render('errors/403');
        return false;
    }
}
