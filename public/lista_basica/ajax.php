<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Auth\Autenticador;
use App\Controller\ListaBasicaController;
use App\Http\AjaxDispatcher;
use App\Sanitizer\Sanitizer;

AjaxDispatcher::dispatch([
    'buscarProdutos' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ListaBasicaController::buscarProdutos(
            (string) ($p['termo'] ?? ''),
            (string) ($p['tipo'] ?? 'descricao')
        ),
    ],
    'buscarPecas' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ListaBasicaController::buscarPecas(
            (string) ($p['termo'] ?? ''),
            (string) ($p['tipo'] ?? 'descricao')
        ),
    ],
    'buscarPecasPorProduto' => [
        'method'  => 'GET',
        'handler' => fn(array $p) => ListaBasicaController::buscarPecasPorProduto(Sanitizer::int($p['produto'] ?? 0)),
    ],
    'adicionarPeca' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ListaBasicaController::adicionarPeca(
            Sanitizer::int($p['produto'] ?? 0),
            Sanitizer::int($p['peca'] ?? 0)
        ),
    ],
    'removerPeca' => [
        'method'  => 'POST',
        'handler' => fn(array $p) => ListaBasicaController::removerPeca(Sanitizer::int($p['id'] ?? $p['lista_basica'] ?? 0)),
    ],
    'relatorio' => [
        'method'  => 'GET',
        'stream'  => true,
        'handler' => fn(array $p) => ListaBasicaController::exportarCsv(
            Sanitizer::int($p['produto'] ?? 0),
            (int) Autenticador::getPosto()
        ),
    ],
]);
