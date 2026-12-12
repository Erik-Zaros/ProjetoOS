<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DefeitoConstatadoService;
use App\Service\Export\CsvExporter;
use App\Service\Export\DefeitoConstatadoCsvExportService;

class DefeitoConstatadoController
{
    public static function cadastrar(array $dados): array
    {
        return (new DefeitoConstatadoService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new DefeitoConstatadoService())->atualizar($dados);
    }

    public static function buscar(int $id): array
    {
        return (new DefeitoConstatadoService())->buscarPorId($id);
    }

    public static function listar(): array
    {
        return (new DefeitoConstatadoService())->listarTodos();
    }

    public static function listarAtivos(): array
    {
        return (new DefeitoConstatadoService())->listarAtivos();
    }

    public static function exportarListagemCsv(int $posto): void
    {
        $service = new DefeitoConstatadoCsvExportService();

        try {
            if (!$service->temRegistros($posto)) {
                header('Location: ../../view/defeito_constatado?alerta=true');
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

        (new CsvExporter())->stream('defeito_constatado.csv', $service->headers(), $linhas);
    }
}
