<?php

namespace App\Service\Export;

use App\Core\Db;

class ListaBasicaCsvExportService
{
    public function headers(): array
    {
        return ['Código Peça', 'Descrição Peça', 'Status', 'Data Cadastro'];
    }

    public function buscarProduto(int $produtoId, int $posto): ?array
    {
        $res = Db::execute(
            'SELECT codigo, descricao FROM tbl_produto WHERE produto = $1 AND posto = $2 LIMIT 1',
            [$produtoId, $posto]
        );

        if ($res === false || pg_num_rows($res) === 0) {
            return null;
        }

        return pg_fetch_assoc($res);
    }

    public function linhas(int $produtoId, int $posto): iterable
    {
        $res = Db::execute("
            SELECT p.codigo,
                   p.descricao,
                   CASE WHEN p.ativo IS TRUE THEN 'Ativo' ELSE 'Inativo' END AS status,
                   to_char(p.data_input, 'DD/MM/YYYY') AS data_cadastro
            FROM tbl_lista_basica lb
            INNER JOIN tbl_peca p ON lb.peca = p.peca
            WHERE lb.produto = $1 AND lb.posto = $2
            ORDER BY p.descricao ASC
        ", [$produtoId, $posto]);

        if ($res === false) {
            throw new \RuntimeException('Erro ao consultar lista básica.');
        }

        return $this->iterar($res);
    }

    private function iterar($res): \Generator
    {
        if (pg_num_rows($res) === 0) {
            yield ['Nenhuma peça amarrada para este produto', '', '', ''];
            return;
        }

        while ($row = pg_fetch_assoc($res)) {
            yield [
                $row['codigo'],
                $row['descricao'],
                $row['status'],
                $row['data_cadastro'],
            ];
        }
    }
}
