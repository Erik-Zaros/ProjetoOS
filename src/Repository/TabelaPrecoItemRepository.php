<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\TabelaPrecoItem;
use App\Model\LogAuditor;

class TabelaPrecoItemRepository extends BaseRepository
{
    public function buscarPorChave(int $tabelaPreco, ?int $produto, ?int $peca): ?array
    {
        if ($produto !== null && $produto > 0) {
            $sql = "
                SELECT tabela_preco_item, tabela_preco, produto, peca, valor
                FROM tbl_tabela_preco_item
                WHERE posto = $1 AND tabela_preco = $2 AND produto = $3
                LIMIT 1
            ";
            return $this->fetchOne($sql, [$this->posto, $tabelaPreco, $produto]);
        }

        if ($peca !== null && $peca > 0) {
            $sql = "
                SELECT tabela_preco_item, tabela_preco, produto, peca, valor
                FROM tbl_tabela_preco_item
                WHERE posto = $1 AND tabela_preco = $2 AND peca = $3
                LIMIT 1
            ";
            return $this->fetchOne($sql, [$this->posto, $tabelaPreco, $peca]);
        }

        return null;
    }

    public function inserir(TabelaPrecoItem $item): ?int
    {
        $sql = "
            INSERT INTO tbl_tabela_preco_item (tabela_preco, posto, produto, peca, valor)
            VALUES ($1, $2, $3, $4, $5)
            RETURNING tabela_preco_item
        ";

        $novoId = $this->fetchValue($sql, [
            $item->getTabelaPreco(),
            $this->posto,
            $item->getProduto(),
            $item->getPeca(),
            $item->getValor(),
        ], 'tabela_preco_item');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_tabela_preco_item',
            (string) $novoId,
            'insert',
            null,
            [
                'tabela_preco' => $item->getTabelaPreco(),
                'produto'      => $item->getProduto(),
                'peca'         => $item->getPeca(),
                'valor'        => $item->getValor(),
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizarValor(int $id, float $valor, array $antes = []): bool
    {
        $sql = "
            UPDATE tbl_tabela_preco_item
               SET valor = $1
             WHERE tabela_preco_item = $2 AND posto = $3
        ";

        $res = $this->execute($sql, [$valor, $id, $this->posto]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_tabela_preco_item',
                (string) $id,
                'update',
                $antes,
                ['valor' => $valor],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function listarPorItem(string $tipo, int $itemId): array
    {
        $coluna = $tipo === 'produto' ? 'tpi.produto' : 'tpi.peca';

        $sql = "
            SELECT
                tpi.tabela_preco_item,
                tpi.tabela_preco,
                tp.codigo AS tabela_codigo,
                tp.descricao AS tabela_descricao,
                tpi.produto,
                tpi.peca,
                tpi.valor,
                to_char(tpi.data_input, 'DD/MM/YYYY HH24:MI') AS data_input
            FROM tbl_tabela_preco_item tpi
            JOIN tbl_tabela_preco tp ON tp.tabela_preco = tpi.tabela_preco AND tp.posto = tpi.posto
            WHERE tpi.posto = $1
              AND {$coluna} = $2
            ORDER BY tp.descricao ASC
        ";

        return $this->fetchAll($sql, [$this->posto, $itemId]);
    }

    public function buscarPrecosPecasNaTabela(int $tabelaPreco, array $pecaIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $pecaIds), fn($v) => $v > 0)));
        if (empty($ids) || $tabelaPreco <= 0) {
            return [];
        }

        $placeholders = [];
        $params       = [$this->posto, $tabelaPreco];
        $idx          = 3;

        foreach ($ids as $id) {
            $placeholders[] = '$' . $idx;
            $params[]       = $id;
            $idx++;
        }

        $sql = "
            SELECT peca, valor
            FROM tbl_tabela_preco_item
            WHERE posto = $1
              AND tabela_preco = $2
              AND peca IN (" . implode(',', $placeholders) . ")
        ";

        $rows  = $this->fetchAll($sql, $params);
        $mapa  = [];

        foreach ($rows as $row) {
            $mapa[(int) $row['peca']] = (float) $row['valor'];
        }

        return $mapa;
    }
}
