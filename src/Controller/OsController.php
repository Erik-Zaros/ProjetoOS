<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\OsService;
use App\Service\Export\CsvExporter;
use App\Service\Export\OsCsvExportService;

class OsController
{
    public static function cadastrar(array $dados): array
    {
        return (new OsService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new OsService())->atualizar($dados);
    }

    public static function buscar(int $os): array
    {
        return (new OsService())->buscarPorId($os);
    }

    public static function listar(): array
    {
        return (new OsService())->listarTodos();
    }

    public static function filtrar(array $filtros): array
    {
        return (new OsService())->filtrar($filtros);
    }

    public static function painelTecnico(array $filtros = []): array
    {
        return (new OsService())->painelTecnico($filtros);
    }

    public static function consertar(int $os): array
    {
        return (new OsService())->consertar($os);
    }

    public static function finalizar(int $os): array
    {
        return (new OsService())->finalizar($os);
    }

    public static function cancelar(int $os): array
    {
        return (new OsService())->cancelar($os);
    }

    public static function osPress(int $os): array
    {
        return (new OsService())->osPress($os);
    }

    public static function listarStatus(): array
    {
        return (new OsService())->listarStatus();
    }

    public static function exportarListagemCsv(int $posto): void
    {
        $service = new OsCsvExportService();

        try {
            if (!$service->temRegistros($posto)) {
                header('Location: ../../view/consulta_os?alerta=true');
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

        (new CsvExporter())->stream('Relatorio_OS.csv', $service->headers(), $linhas);
    }
}
