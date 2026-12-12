<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ListaBasica;

class ListaBasicaRepository extends BaseRepository
{
    public function inserir(ListaBasica $listaBasica): bool
    {
        $sql = "
            INSERT INTO tbl_lista_basica (produto, peca, posto)
            VALUES ($1, $2, $3)
            ON CONFLICT (produto, peca) DO NOTHING
        ";

        $res = $this->execute($sql, [
            $listaBasica->getProduto(),
            $listaBasica->getPeca(),
            $this->posto,
        ]);

        return $res !== false;
    }

    public function remover(int $listaBasicaId): bool
    {
        $sql = "DELETE FROM tbl_lista_basica WHERE lista_basica = $1 AND posto = $2";
        $res = $this->execute($sql, [$listaBasicaId, $this->posto]);

        return $res !== false && pg_affected_rows($res) > 0;
    }

    public function existeVinculo(int $produtoId, int $pecaId): bool
    {
        $sql = "
            SELECT peca
            FROM tbl_lista_basica
            WHERE posto = $1
              AND produto = $2
              AND peca = $3
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$this->posto, $produtoId, $pecaId]) !== null;
    }

    public function buscarPecasPorProduto(int $produtoId): array
    {
        $sql = "
            SELECT tbl_lista_basica.lista_basica,
                   tbl_peca.peca,
                   tbl_peca.codigo,
                   tbl_peca.descricao,
                   tbl_peca.ativo
            FROM tbl_lista_basica
            INNER JOIN tbl_peca ON tbl_lista_basica.peca = tbl_peca.peca
            WHERE tbl_lista_basica.produto = $1
              AND tbl_lista_basica.posto = $2
            ORDER BY tbl_peca.descricao ASC
        ";

        return $this->fetchAll($sql, [$produtoId, $this->posto]);
    }

    public function buscarProdutos(string $termo, string $tipo = 'descricao'): array
    {
        $coluna = $tipo === 'codigo' ? 'codigo' : 'descricao';
        $params = [$this->posto];
        $cond   = '';

        $termo = trim($termo);
        if ($termo !== '') {
            $params[] = '%' . $termo . '%';
            $cond     = ($tipo === 'ambos')
                ? ' AND (codigo ILIKE $2 OR descricao ILIKE $2)'
                : " AND {$coluna} ILIKE $2";
        }

        $sql = "
            SELECT produto, codigo, descricao, ativo
            FROM tbl_produto
            WHERE posto = $1
            {$cond}
            ORDER BY descricao ASC
            LIMIT 100
        ";

        return $this->fetchAll($sql, $params);
    }

    public function buscarPecas(string $termo, string $tipo = 'descricao'): array
    {
        $coluna = $tipo === 'codigo' ? 'codigo' : 'descricao';
        $params = [$this->posto];
        $cond   = '';

        $termo = trim($termo);
        if ($termo !== '') {
            $params[] = '%' . $termo . '%';
            $cond     = ($tipo === 'ambos')
                ? ' AND (codigo ILIKE $2 OR descricao ILIKE $2)'
                : " AND {$coluna} ILIKE $2";
        }

        $sql = "
            SELECT peca, codigo, descricao, ativo
            FROM tbl_peca
            WHERE posto = $1
            {$cond}
            ORDER BY descricao ASC
            LIMIT 100
        ";

        return $this->fetchAll($sql, $params);
    }
}
