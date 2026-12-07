<?php

namespace app\controllers;
use Flight;

class TestController
{

    public function __construct()
    {
        // Blabla   
    }

    public function index()
    {

        Flight::render('test/index', [
            'message' => 'Hello'
        ]);
    }
}