<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ProdutoService;
use App\Service\Export\CsvExporter;
use App\Service\Export\ProdutoCsvExportService;

class ProdutoController
{
    public static function cadastrar(array $dados): array
    {
        return (new ProdutoService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new ProdutoService())->atualizar($dados);
    }

    public static function buscar(int $produto): array
    {
        return (new ProdutoService())->buscarPorId($produto);
    }

    public static function listar(): array
    {
        return (new ProdutoService())->listarTodos();
    }

    public static function apagar(int $produto): array
    {
        return (new ProdutoService())->excluir($produto);
    }

    public static function autocomplete(string $termo): array
    {
        return (new ProdutoService())->autocomplete($termo);
    }

    public static function lupa(string $tipo = 'descricao', string $termo = '', bool $somenteAtivos = false): array
    {
        return (new ProdutoService())->buscarLupa($tipo, $termo, $somenteAtivos);
    }

    public static function exportarListagemCsv(int $posto): void
    {
        $service = new ProdutoCsvExportService();

        try {
            if (!$service->temRegistros($posto)) {
                header('Location: ../../view/produto?alerta=true');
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

        (new CsvExporter())->stream('relatorio_produto.csv', $service->headers(), $linhas);
    }
}
