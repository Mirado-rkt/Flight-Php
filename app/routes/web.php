<?php

use app\controllers\TestController;
use app\controllers\MemberController;
use app\controllers\BookController;
use app\controllers\BookController;
use app\controllers\MemberController;

Flight::route('GET /hello', [TestController::class, 'index']);
Flight::route('GET /adherents/@id:[0-9]+', [MemberController::class, 'show']);
Flight::route('GET /livres/@id:[0-9]+', [BookController::class, 'show']);

Flight::route('GET /hello', [TestController::class, 'index']);
Flight::route('GET /books', [BookController::class, 'index']);
Flight::route('GET /members', [MemberController::class, 'index']);
