<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\TabelaPrecoService;
use App\Service\Export\CsvExporter;
use App\Service\Export\TabelaPrecoCsvExportService;

class TabelaPrecoController
{
    public static function cadastrar(array $dados): array
    {
        return (new TabelaPrecoService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new TabelaPrecoService())->atualizar($dados);
    }

    public static function buscar(int $id): array
    {
        return (new TabelaPrecoService())->buscarPorId($id);
    }

    public static function listar(): array
    {
        return (new TabelaPrecoService())->listarTodos();
    }

    public static function listarAtivos(): array
    {
        return (new TabelaPrecoService())->listarAtivos();
    }

    public static function exportarListagemCsv(int $posto): void
    {
        $service = new TabelaPrecoCsvExportService();

        try {
            if (!$service->temRegistros($posto)) {
                header('Location: ../../view/tabela_preco?alerta=true');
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

        (new CsvExporter())->stream('tabela_preco.csv', $service->headers(), $linhas);
    }
}
