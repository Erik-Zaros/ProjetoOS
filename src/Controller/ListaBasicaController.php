<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ListaBasicaService;
use App\Service\Export\CsvExporter;
use App\Service\Export\ListaBasicaCsvExportService;

class ListaBasicaController
{
    public static function buscarProdutos(string $termo, string $tipo = 'descricao'): array
    {
        return (new ListaBasicaService())->buscarProdutos($termo, $tipo);
    }

    public static function buscarPecasPorProduto(int $produtoId): array
    {
        return (new ListaBasicaService())->buscarPecasPorProduto($produtoId);
    }

    public static function buscarPecas(string $termo, string $tipo = 'descricao'): array
    {
        return (new ListaBasicaService())->buscarPecas($termo, $tipo);
    }

    public static function adicionarPeca(int $produtoId, int $pecaId): array
    {
        return (new ListaBasicaService())->adicionarPeca($produtoId, $pecaId);
    }

    public static function removerPeca(int $listaBasicaId): array
    {
        return (new ListaBasicaService())->removerPeca($listaBasicaId);
    }

    public static function exportarCsv(int $produtoId, int $posto): void
    {
        $service = new ListaBasicaCsvExportService();

        try {
            $produto = $service->buscarProduto($produtoId, $posto);
            if (!$produto) {
                http_response_code(404);
                header('Content-Type: text/plain; charset=UTF-8');
                echo 'Produto não encontrado.';
                return;
            }

            $linhas = $service->linhas($produtoId, $posto);
        } catch (\Throwable $e) {
            error_log($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Não foi possível gerar o arquivo.';
            return;
        }

        (new CsvExporter())->stream("relatorio_lista_basica_{$produto['codigo']}.csv", $service->headers(), $linhas);
    }
}
