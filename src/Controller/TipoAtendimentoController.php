<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\TipoAtendimentoService;
use App\Service\Export\CsvExporter;
use App\Service\Export\TipoAtendimentoCsvExportService;

class TipoAtendimentoController
{
    public static function cadastrar(array $dados): array
    {
        return (new TipoAtendimentoService())->cadastrar($dados);
    }

    public static function editar(array $dados): array
    {
        return (new TipoAtendimentoService())->atualizar($dados);
    }

    public static function buscar(int $tipoAtendimento): array
    {
        return (new TipoAtendimentoService())->buscarPorId($tipoAtendimento);
    }

    public static function listar(): array
    {
        return (new TipoAtendimentoService())->listarTodos();
    }

    public static function exportarListagemCsv(int $posto): void
    {
        $service = new TipoAtendimentoCsvExportService();

        try {
            if (!$service->temRegistros($posto)) {
                header('Location: ../../view/tipo_atendimento?alerta=true');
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

        (new CsvExporter())->stream('relatorio_tipo_atendimento.csv', $service->headers(), $linhas);
    }
}
