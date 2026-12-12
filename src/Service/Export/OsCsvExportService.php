<?php

namespace App\Service\Export;

use App\Core\Db;

class OsCsvExportService
{
    public function headers(): array
    {
        return [
            'OS', 'Data Abertura', 'Status OS', 'Nome Consumidor', 'CPF Consumidor',
            'CEP Consumidor', 'Endereço Consumidor', 'Bairro Consumidor', 'Número Consumidor',
            'Cidade Consumidor', 'Estado Consumidor', 'Código Produto', 'Descrição Produto', 'Status Produto'
        ];
    }

    public function temRegistros(int $posto): bool
    {
        $res = Db::execute('SELECT 1 FROM tbl_os WHERE posto = $1 LIMIT 1', [$posto]);
        return $res !== false && pg_num_rows($res) > 0;
    }

    public function linhas(int $posto): iterable
    {
        $res = Db::execute("
            SELECT
                os.os AS ordem_servico,
                to_char(os.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                COALESCE(st.descricao, 'Aguardando Análise') AS status_os,
                prod.codigo AS codigo_produto,
                prod.descricao AS descricao_produto,
                CASE
                    WHEN prod.ativo IS TRUE THEN 'Ativo'
                    ELSE 'Inativo'
                END AS status_produto,
                COALESCE(cli.nome, os.nome_consumidor) AS nome_consumidor,
                COALESCE(cli.cpf, os.cpf_consumidor) AS cpf_consumidor,
                COALESCE(cli.cep, os.cep_consumidor) AS cep_consumidor,
                COALESCE(cli.endereco, os.endereco_consumidor) AS endereco_consumidor,
                COALESCE(cli.bairro, os.bairro_consumidor) AS bairro_consumidor,
                COALESCE(cli.numero, os.numero_consumidor) AS numero_consumidor,
                COALESCE(cli.cidade, os.cidade_consumidor) AS cidade_consumidor,
                COALESCE(cli.estado, os.estado_consumidor) AS estado_consumidor
            FROM tbl_os os
            LEFT JOIN tbl_status_os st ON st.status_os = os.status_os
            LEFT JOIN tbl_produto prod ON os.produto = prod.produto
            LEFT JOIN tbl_cliente cli ON os.cliente = cli.cliente
            WHERE os.posto = $1
            ORDER BY os.os ASC
        ", [$posto]);

        if ($res === false) {
            throw new \RuntimeException('Erro ao consultar ordens de serviço.');
        }

        return $this->iterar($res);
    }

    private function iterar($res): \Generator
    {
        while ($row = pg_fetch_assoc($res)) {
            yield [
                $row['ordem_servico'],
                $row['data_abertura'],
                $row['status_os'],
                $row['nome_consumidor'],
                $row['cpf_consumidor'],
                $row['cep_consumidor'],
                $row['endereco_consumidor'],
                $row['bairro_consumidor'],
                $row['numero_consumidor'],
                $row['cidade_consumidor'],
                $row['estado_consumidor'],
                $row['codigo_produto'],
                $row['descricao_produto'],
                $row['status_produto'],
            ];
        }
    }
}
