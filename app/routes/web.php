<?php

use app\controllers\TestController;
use app\controllers\MemberController;
use app\controllers\BookController;

Flight::route('GET /hello', [TestController::class, 'index']);
Flight::route('GET /adherents/@id:[0-9]+', [MemberController::class, 'show']);
Flight::route('GET /livres/@id:[0-9]+', [BookController::class, 'show']);
