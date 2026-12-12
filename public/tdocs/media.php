<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\TdocsController;
use App\Sanitizer\Sanitizer;

Autenticador::iniciarApi();

$id = Sanitizer::string($_GET['id'] ?? '');
$v  = Sanitizer::string($_GET['v'] ?? 'thumb');

TdocsController::media($id, $v);
