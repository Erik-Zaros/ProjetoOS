<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PecaService;
use App\Service\Export\CsvExporter;
use App\Service\Export\PecaCsvExportService;

class PecaController
{
    public static function cadastrar(array $dados): array
    {
        return (new PecaService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new PecaService())->atualizar($dados);
    }

    public static function buscar(string $codigo): array
    {
        return (new PecaService())->buscarPorCodigo($codigo);
    }

    public static function listar(): array
    {
        return (new PecaService())->listarTodos();
    }

    public static function apagar(int $peca): array
    {
        return (new PecaService())->excluir($peca);
    }

    public static function autocomplete(string $termo): array
    {
        return (new PecaService())->autocomplete($termo);
    }

    public static function lupa(string $tipo = 'descricao', string $termo = '', bool $somenteAtivos = false): array
    {
        return (new PecaService())->buscarLupa($tipo, $termo, $somenteAtivos);
    }

    public static function exportarListagemCsv(int $posto): void
    {
        $service = new PecaCsvExportService();

        try {
            if (!$service->temRegistros($posto)) {
                header('Location: ../../view/peca?alerta=true');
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

        (new CsvExporter())->stream('relatorio_peca.csv', $service->headers(), $linhas);
    }
}
