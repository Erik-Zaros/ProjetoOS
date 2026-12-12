<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\AuthController;
use App\Http\AjaxDispatcher;

AjaxDispatcher::dispatch([
    'login' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => AuthController::login($p),
    ],
], autenticar: false);
