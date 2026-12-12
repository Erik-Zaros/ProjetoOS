<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ServicoRealizadoService;
use App\Service\Export\CsvExporter;
use App\Service\Export\ServicoRealizadoCsvExportService;

class ServicoRealizadoController
{
    public static function cadastrar(array $dados): array
    {
        return (new ServicoRealizadoService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new ServicoRealizadoService())->atualizar($dados);
    }

    public static function buscar(int $servicoRealizado): array
    {
        return (new ServicoRealizadoService())->buscarPorId($servicoRealizado);
    }

    public static function listar(): array
    {
        return (new ServicoRealizadoService())->listarTodos();
    }

    public static function listarAtivos(): array
    {
        return (new ServicoRealizadoService())->listarAtivos();
    }

    public static function apagar(int $servicoRealizado): array
    {
        return (new ServicoRealizadoService())->excluir($servicoRealizado);
    }

    public static function exportarListagemCsv(int $posto): void
    {
        $service = new ServicoRealizadoCsvExportService();

        try {
            if (!$service->temRegistros($posto)) {
                header('Location: ../../view/servico_realizado?alerta=true');
                exit;
            }

            $linhas = $service->linhas($posto);
        } catch (\Throwable $e) {
            error_log($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Não foi possível gerar o arquivo.';
            return;
        }

        (new CsvExporter())->stream('servico_realizado.csv', $service->headers(), $linhas);
    }
}
