<?php

namespace App\Service\Export;

use App\Core\Db;

class ServicoRealizadoCsvExportService
{
    public function headers(): array
    {
        return ['Descrição', 'Status', 'Usa Estoque', 'Data Cadastro'];
    }

    public function temRegistros(int $posto): bool
    {
        $res = Db::execute('SELECT 1 FROM tbl_servico_realizado WHERE posto = $1 LIMIT 1', [$posto]);
        return $res !== false && pg_num_rows($res) > 0;
    }

    public function linhas(int $posto): iterable
    {
        $res = Db::execute("
            SELECT descricao,
                   CASE WHEN ativo IS TRUE THEN 'Ativo' ELSE 'Inativo' END AS ativo,
                   CASE WHEN usa_estoque IS TRUE THEN 'Sim' ELSE 'Não' END AS usa_estoque,
                   to_char(data_input, 'DD/MM/YYYY') AS data_input
            FROM tbl_servico_realizado
            WHERE posto = $1
            ORDER BY descricao ASC
        ", [$posto]);

        if ($res === false) {
            throw new \RuntimeException('Erro ao consultar serviços realizados.');
        }

        return $this->iterar($res);
    }

    private function iterar($res): \Generator
    {
        while ($row = pg_fetch_assoc($res)) {
            yield [
                $row['descricao'],
                $row['ativo'],
                $row['usa_estoque'],
                $row['data_input'],
            ];
        }
    }
}
