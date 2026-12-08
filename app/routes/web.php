<?php

use app\controllers\BookController;
use app\controllers\LoanController;
use app\controllers\MemberController;
use app\controllers\TestController;
use app\controllers\CategoryController;
use app\controllers\UserController;

Flight::route('GET /hello', [TestController::class, 'index']);

Flight::route('GET /hello', [TestController::class, 'index']);
Flight::route('GET /adherents/@id:[0-9]+', [MemberController::class, 'show']);
Flight::route('GET /livres/nouveau', [BookController::class, 'create']);
Flight::route('POST /livres', [BookController::class, 'store']);
Flight::route('GET /livres/@id:[0-9]+/modifier', [BookController::class, 'edit']);
Flight::route('POST /livres/@id:[0-9]+', [BookController::class, 'update']);
Flight::route('POST /livres/@id:[0-9]+/supprimer', [BookController::class, 'delete']);
Flight::route('GET /livres/@id:[0-9]+', [BookController::class, 'show']);
Flight::route('GET /utilisateurs/@id:[0-9]+/modifier', [UserController::class, 'edit']);
Flight::route('POST /utilisateurs/@id:[0-9]+', [UserController::class, 'update']);
Flight::route('POST /utilisateurs/@id:[0-9]+/supprimer', [UserController::class, 'delete']);
Flight::route('GET /categories/nouvelle', [CategoryController::class, 'create']);
Flight::route('POST /categories', [CategoryController::class, 'store']);
Flight::route('GET /emprunts/nouveau', [LoanController::class, 'create']);
Flight::route('POST /emprunts', [LoanController::class, 'store']);
Flight::route('POST /emprunts/@id:[0-9]+/supprimer', [LoanController::class, 'delete']);
Flight::route('GET /books', [BookController::class, 'index']);
Flight::route('GET /members', [MemberController::class, 'index']);
Flight::route('GET /adherents/@id:[0-9]+', [MemberController::class, 'show']);
Flight::route('GET /livres/@id:[0-9]+', [BookController::class, 'show']);
Flight::route('GET /emprunts/@id:[0-9]+', [LoanController::class, 'show']);
