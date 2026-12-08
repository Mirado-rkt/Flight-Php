<?php

use app\controllers\BookController;
use app\controllers\LoanController;
use app\controllers\MemberController;
use app\controllers\TestController;
use app\controllers\CategoryController;

Flight::route('GET /hello', [TestController::class, 'index']);

Flight::route('GET /hello', [TestController::class, 'index']);
Flight::route('GET /adherents/@id:[0-9]+', [MemberController::class, 'show']);
Flight::route('GET /livres/nouveau', [BookController::class, 'create']);
Flight::route('POST /livres', [BookController::class, 'store']);
Flight::route('GET /livres/@id:[0-9]+', [BookController::class, 'show']);
Flight::route('GET /categories/nouvelle', [CategoryController::class, 'create']);
Flight::route('POST /categories', [CategoryController::class, 'store']);
Flight::route('GET /emprunts/nouveau', [LoanController::class, 'create']);
Flight::route('POST /emprunts', [LoanController::class, 'store']);
Flight::route('GET /books', [BookController::class, 'index']);
Flight::route('GET /members', [MemberController::class, 'index']);
Flight::route('GET /adherents/@id:[0-9]+', [MemberController::class, 'show']);
Flight::route('GET /livres/@id:[0-9]+', [BookController::class, 'show']);
Flight::route('GET /emprunts/@id:[0-9]+', [LoanController::class, 'show']);
