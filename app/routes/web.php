<?php

use app\controllers\TestController;
use app\controllers\BookController;
use app\controllers\MemberController;

Flight::route('GET /hello', [TestController::class, 'index']);
Flight::route('GET /books', [BookController::class, 'index']);
Flight::route('GET /members', [MemberController::class, 'index']);
