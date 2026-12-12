<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Repository\DefeitoConstatadoRepository;
use App\Repository\DiagnosticoRepository;
use App\Repository\OsRepository;
use App\Response\Response;

class DiagnosticoService
{
    private DiagnosticoRepository $repo;
    private DefeitoConstatadoRepository $defeitoRepo;
    private OsRepository $osRepo;

    public function __construct(?int $posto = null, ?int $usuario = null)
    {
        $postoId   = $posto ?? (int) Autenticador::getPosto();
        $usuarioId = $usuario ?? (int) Autenticador::getUsuario();

        $this->repo        = new DiagnosticoRepository($postoId, $usuarioId);
        $this->defeitoRepo = new DefeitoConstatadoRepository($postoId, $usuarioId);
        $this->osRepo      = new OsRepository($postoId, $usuarioId);
    }

    public function listarPorOs(int $os): array
    {
        if ($os <= 0) {
            return Response::ok([]);
        }

        return Response::ok($this->repo->listarPorOs($os));
    }

    public function listarDefeitosDisponiveis(): array
    {
        return Response::ok($this->defeitoRepo->listarAtivos());
    }

    public function adicionar(int $os, int $defeitoConstatado): array
    {
        if ($os <= 0 || $defeitoConstatado <= 0) {
            return Response::validationError(['defeito_constatado' => 'Informe a OS e o defeito constatado.']);
        }

        $osRow = $this->osRepo->buscarPorId($os);
        if (!$osRow) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $osRow['status_codigo'] ?? '';
        if (in_array($statusCodigo, ['finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada'], true)) {
            return Response::error('Não é possível alterar diagnóstico de OS finalizada ou cancelada.', 422);
        }

        $defeito = $this->defeitoRepo->buscarPorId($defeitoConstatado);
        if (!$defeito || !$defeito->isAtivo()) {
            return Response::notFound('Defeito constatado não encontrado ou inativo.');
        }

        if ($this->repo->existe($os, $defeitoConstatado)) {
            return Response::alert('Este defeito constatado já foi adicionado na OS.');
        }

        $novoId = $this->repo->inserir($os, $defeitoConstatado);
        if (!$novoId) {
            return Response::error('Erro ao adicionar diagnóstico.', 500);
        }

        $this->osRepo->atualizarStatusBanco($os);

        return Response::created([
            'diagnostico' => $novoId,
            'lista'       => $this->repo->listarPorOs($os),
        ], 'Defeito constatado adicionado com sucesso!');
    }

    public function remover(int $diagnostico, int $os): array
    {
        if ($diagnostico <= 0 || $os <= 0) {
            return Response::error('Diagnóstico ou OS inválida.', 400);
        }

        $osRow = $this->osRepo->buscarPorId($os);
        if (!$osRow) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $osRow['status_codigo'] ?? '';
        if (in_array($statusCodigo, ['finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada'], true)) {
            return Response::error('Não é possível alterar diagnóstico de OS finalizada ou cancelada.', 422);
        }

        if (!$this->repo->remover($diagnostico, $os)) {
            return Response::notFound('Diagnóstico não encontrado.');
        }

        $this->osRepo->atualizarStatusBanco($os);

        return Response::ok([
            'diagnostico' => $diagnostico,
            'lista'       => $this->repo->listarPorOs($os),
        ], 'Defeito constatado removido com sucesso!');
    }
}
