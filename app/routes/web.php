<?php

use app\controllers\BookController;
use app\controllers\LoanController;
use app\controllers\MemberController;
use app\controllers\TestController;

Flight::route('GET /hello', [TestController::class, 'index']);
Flight::route('GET /books', [BookController::class, 'index']);
Flight::route('GET /members', [MemberController::class, 'index']);
Flight::route('GET /adherents/@id:[0-9]+', [MemberController::class, 'show']);
Flight::route('GET /livres/@id:[0-9]+', [BookController::class, 'show']);
Flight::route('GET /emprunts/@id:[0-9]+', [LoanController::class, 'show']);
