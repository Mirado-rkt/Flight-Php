<?php

use app\controllers\TestController;

Flight::route('GET /hello', [TestController::class, 'index']);