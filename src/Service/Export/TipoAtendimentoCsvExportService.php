<?php

namespace App\Service\Export;

use App\Core\Db;

class TipoAtendimentoCsvExportService
{
    public function headers(): array
    {
        return ['Código Tipo Atendimento', 'Descrição Tipo Atendimento', 'Status Tipo Atendimento', 'Data Cadastro'];
    }

    public function temRegistros(int $posto): bool
    {
        $res = Db::execute('SELECT 1 FROM tbl_tipo_atendimento WHERE posto = $1 LIMIT 1', [$posto]);
        return $res !== false && pg_num_rows($res) > 0;
    }

    public function linhas(int $posto): iterable
    {
        $res = Db::execute("
            SELECT codigo,
                   descricao,
                   CASE WHEN ativo IS TRUE THEN 'Ativo' ELSE 'Inativo' END AS ativo,
                   to_char(data_input, 'DD/MM/YYYY') AS data_input
            FROM tbl_tipo_atendimento
            WHERE posto = $1
            ORDER BY codigo ASC
        ", [$posto]);

        if ($res === false) {
            throw new \RuntimeException('Erro ao consultar tipos de atendimento.');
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
