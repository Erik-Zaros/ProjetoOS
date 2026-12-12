<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Estoque;

class EstoqueRepository extends BaseRepository
{
    public function lancar(Estoque $estoque): array
    {
        $sql = "SELECT fn_lanca_movimentacao_estoque($1, $2, $3, $4, $5, $6, $7, $8) AS mov";

        $res = $this->execute($sql, [
            $this->posto,
            $estoque->getProduto(),
            $estoque->getPeca(),
            $estoque->getTipo() !== '' ? $estoque->getTipo() : null,
            $estoque->getQtde(),
            $estoque->getOs(),
            $estoque->getMotivo(),
            $this->usuario,
        ]);

        if (!$res) {
            return ['ok' => false, 'message' => $this->lastErrorMessage()];
        }

        if (pg_num_rows($res) === 0) {
            return ['ok' => false, 'message' => 'Sem retorno da função.'];
        }

        return [
            'ok'  => true,
            'mov' => pg_fetch_result($res, 0, 'mov'),
        ];
    }

    public function saldo($produto = null, $peca = null): int
    {
        if ($produto !== null && $produto !== '') {
            $val = $this->fetchValue(
                "SELECT COALESCE(qtde, 0) AS qt FROM tbl_estoque WHERE posto = $1 AND produto = $2",
                [$this->posto, (int) $produto],
                'qt'
            );
            return $val !== null ? (int) $val : 0;
        }

        if ($peca !== null && $peca !== '') {
            $val = $this->fetchValue(
                "SELECT COALESCE(qtde, 0) AS qt FROM tbl_estoque WHERE posto = $1 AND peca = $2",
                [$this->posto, (int) $peca],
                'qt'
            );
            return $val !== null ? (int) $val : 0;
        }

        return 0;
    }

    public function listarMovimentos($produto = null, $peca = null, int $limit = 20): array
    {
        $limit = max(1, $limit);

        if ($produto !== null && $produto !== '') {
            $sql = "
                SELECT m.estoque_movimento,
                       to_char(m.data_input, 'DD/MM/YYYY HH24:MI') AS data,
                       CASE WHEN m.tipo = 'E' THEN 'E' ELSE 'S' END AS tipo,
                       m.qtde,
                       m.os,
                       m.motivo,
                       p.descricao AS item
                FROM tbl_estoque_movimento m
                INNER JOIN tbl_produto p ON p.produto = m.produto AND p.posto = m.posto
                WHERE m.posto = $1
                  AND m.produto = $2
                ORDER BY m.estoque_movimento DESC
                LIMIT $3
            ";
            return $this->fetchAll($sql, [$this->posto, (int) $produto, $limit]);
        }

        if ($peca !== null && $peca !== '') {
            $sql = "
                SELECT m.estoque_movimento,
                       to_char(m.data_input, 'DD/MM/YYYY HH24:MI') AS data,
                       CASE WHEN m.tipo = 'E' THEN 'E' ELSE 'S' END AS tipo,
                       m.qtde,
                       m.os,
                       m.motivo,
                       pc.descricao AS item
                FROM tbl_estoque_movimento m
                INNER JOIN tbl_peca pc ON pc.peca = m.peca AND pc.posto = m.posto
                WHERE m.posto = $1
                  AND m.peca = $2
                ORDER BY m.estoque_movimento DESC
                LIMIT $3
            ";
            return $this->fetchAll($sql, [$this->posto, (int) $peca, $limit]);
        }

        return [];
    }

    public function existeMovimentoPecaOs(int $peca, int $os): bool
    {
        $sql = "
            SELECT estoque_movimento
            FROM tbl_estoque_movimento
            WHERE posto = $1 AND peca = $2 AND os = $3
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$this->posto, $peca, $os]) !== null;
    }

    public function consultarLista(string $tipo = 'ambos', string $termo = '', bool $somenteSaldo = false): array
    {
        $whereSaldo = $somenteSaldo ? ' AND COALESCE(e.qtde, 0) > 0 ' : '';
        $termo      = trim($termo);
        $params     = [$this->posto];

        $fltProd = '';
        $fltPeca = '';
        if ($termo !== '') {
            $params[] = '%' . $termo . '%';
            $fltProd  = ' AND (p.codigo ILIKE $2 OR p.descricao ILIKE $2) ';
            $fltPeca  = ' AND (pc.codigo ILIKE $2 OR pc.descricao ILIKE $2) ';
        }

        $parts = [];

        if ($tipo === 'produto' || $tipo === 'ambos') {
            $parts[] = "
                SELECT 'PRODUTO' AS tipo_item, p.codigo, p.descricao, COALESCE(e.qtde, 0) AS saldo,
                       (SELECT to_char(m.data_input, 'DD/MM/YYYY HH24:MI') || ' (' || m.qtde || ')'
                          FROM tbl_estoque_movimento m
                         WHERE m.posto = p.posto AND m.produto = p.produto AND m.tipo = 'E'
                         ORDER BY m.estoque_movimento DESC LIMIT 1) AS ult_entrada,
                       (SELECT to_char(m.data_input, 'DD/MM/YYYY HH24:MI') || ' (' || m.qtde || ')'
                          FROM tbl_estoque_movimento m
                         WHERE m.posto = p.posto AND m.produto = p.produto AND m.tipo = 'S'
                         ORDER BY m.estoque_movimento DESC LIMIT 1) AS ult_saida,
                       p.produto AS id, 'produto' AS kind
                  FROM tbl_produto p
                  LEFT JOIN tbl_estoque e ON e.posto = p.posto AND e.produto = p.produto
                 WHERE p.posto = $1 {$fltProd} {$whereSaldo}
            ";
        }

        if ($tipo === 'peca' || $tipo === 'ambos') {
            $parts[] = "
                SELECT 'PEÇA' AS tipo_item, pc.codigo, pc.descricao, COALESCE(e.qtde, 0) AS saldo,
                       (SELECT to_char(m.data_input, 'DD/MM/YYYY HH24:MI') || ' (' || m.qtde || ')'
                          FROM tbl_estoque_movimento m
                         WHERE m.posto = pc.posto AND m.peca = pc.peca AND m.tipo = 'E'
                         ORDER BY m.estoque_movimento DESC LIMIT 1) AS ult_entrada,
                       (SELECT to_char(m.data_input, 'DD/MM/YYYY HH24:MI') || ' (' || m.qtde || ')'
                          FROM tbl_estoque_movimento m
                         WHERE m.posto = pc.posto AND m.peca = pc.peca AND m.tipo = 'S'
                         ORDER BY m.estoque_movimento DESC LIMIT 1) AS ult_saida,
                       pc.peca AS id, 'peca' AS kind
                  FROM tbl_peca pc
                  LEFT JOIN tbl_estoque e ON e.posto = pc.posto AND e.peca = pc.peca
                 WHERE pc.posto = $1 {$fltPeca} {$whereSaldo}
            ";
        }

        if (empty($parts)) {
            return [];
        }

        $sql  = 'SELECT * FROM (' . implode(' UNION ALL ', $parts) . ') x ORDER BY x.descricao ASC';
        $rows = $this->fetchAll($sql, $params);

        foreach ($rows as &$r) {
            $r['saldo'] = (int) $r['saldo'];
        }

        return $rows;
    }
}
