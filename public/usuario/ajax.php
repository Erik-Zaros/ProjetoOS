<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controller\UsuarioController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'listar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => UsuarioController::listar(),
    ],
    'listarModulosPosto' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => UsuarioController::listarModulosPosto(),
    ],
    'buscar' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => UsuarioController::buscar(Sanitizer::int($p['usuario'] ?? 0)),
    ],
    'cadastrar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => UsuarioController::cadastrar($p),
    ],
    'editar' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => UsuarioController::editar($p),
    ],
    'excluir' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => UsuarioController::excluir(Sanitizer::int($p['usuario'] ?? 0)),
    ],
], rawKeys: ['senha', 'pecas', 'hashes', 'modulos']);
