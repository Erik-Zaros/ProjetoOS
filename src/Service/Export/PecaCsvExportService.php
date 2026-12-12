<?php

namespace App\Service\Export;

use App\Core\Db;

class PecaCsvExportService
{
    public function headers(): array
    {
        return ['Código Peça', 'Descrição Peça', 'Status Peça', 'Data Cadastro'];
    }

    public function temRegistros(int $posto): bool
    {
        $res = Db::execute('SELECT 1 FROM tbl_peca WHERE posto = $1 LIMIT 1', [$posto]);
        return $res !== false && pg_num_rows($res) > 0;
    }

    public function linhas(int $posto): iterable
    {
        $res = Db::execute("
            SELECT codigo,
                   descricao,
                   CASE WHEN ativo IS TRUE THEN 'Ativo' ELSE 'Inativo' END AS ativo,
                   to_char(data_input, 'DD/MM/YYYY') AS data_input
            FROM tbl_peca
            WHERE posto = $1
            ORDER BY codigo ASC
        ", [$posto]);

        if ($res === false) {
            throw new \RuntimeException('Erro ao consultar peças.');
        }

        return $this->iterar($res);
    }

    private function iterar($res): \Generator
    {
        while ($row = pg_fetch_assoc($res)) {
            yield [
                $row['codigo'],
                $row['descricao'],
                $row['ativo'],
                $row['data_input'],
            ];
        }
    }
}
