<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\Estoque;
use App\Repository\EstoqueRepository;
use App\Response\Response;
use App\Validator\EstoqueValidator;

class EstoqueService
{
    private EstoqueRepository $repository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new EstoqueRepository($this->posto, $this->usuario);
    }

    public function lancar(array $dados): array
    {
        $erros = EstoqueValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $estoque = new Estoque($dados, $this->posto);
        $res     = $this->repository->lancar($estoque);

        if (empty($res['ok'])) {
            return Response::error($res['message'] ?? 'Falha ao lançar movimentação.', 422);
        }

        return Response::created(['mov' => $res['mov']], 'Movimentação registrada com sucesso!');
    }

    public function saldo($produto = null, $peca = null): array
    {
        return Response::ok([
            'saldo' => $this->repository->saldo($produto, $peca),
        ]);
    }

    public function listarMovimentos($produto = null, $peca = null, int $limit = 20): array
    {
        return Response::ok($this->repository->listarMovimentos($produto, $peca, $limit));
    }

    public function consultar(string $tipo = 'ambos', string $termo = '', bool $somenteSaldo = false): array
    {
        $rows = $this->repository->consultarLista($tipo, $termo, $somenteSaldo);

        $kpi = [
            'total'     => count($rows),
            'com_saldo' => 0,
            'zerados'   => 0,
            'negativos' => 0,
        ];

        foreach ($rows as $r) {
            if ($r['saldo'] > 0) {
                $kpi['com_saldo']++;
            } elseif ($r['saldo'] === 0) {
                $kpi['zerados']++;
            } else {
                $kpi['negativos']++;
            }
        }

        return Response::ok([
            'kpi'  => $kpi,
            'rows' => $rows,
        ]);
    }
}
