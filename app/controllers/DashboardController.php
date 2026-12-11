<?php

namespace app\controllers;

use app\models\DashboardModel;
use app\services\DashboardService;
use Flight;

class DashboardController
{
    public function index(): void
    {
        $data = (new DashboardService(new DashboardModel(Flight::db())))
            ->get(Flight::request()->query->getData());
        Flight::render('dashboard/index', $data);
    }
}
