<?php

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\UserModel;
use app\services\AuditService;
use Flight;

class AuditController
{
    public function index(): void
    {
        $db = Flight::db();
        $data = (new AuditService(new AuditLogModel($db)))->listLogs(Flight::request()->query->getData());
        $data['users'] = (new UserModel($db))->allForManagement();

        Flight::render('admin/journal', $data);
    }
}
