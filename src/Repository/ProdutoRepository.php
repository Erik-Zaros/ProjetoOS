<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Produto;
use App\Model\LogAuditor;

class ProdutoRepository extends BaseRepository
{
    public function inserir(Produto $produto): ?int
    {
        $ativo = $produto->isAtivo() ? 't' : 'f';

        $sql = "
            INSERT INTO tbl_produto (codigo, descricao, ativo, posto)
            VALUES ($1, $2, $3, $4)
            RETURNING produto
        ";

        $novoId = $this->fetchValue($sql, [
            $produto->getCodigo(),
            $produto->getDescricao(),
            $ativo,
            $this->posto,
        ], 'produto');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_produto',
            (string) $novoId,
            'insert',
            null,
            [
                'codigo'    => $produto->getCodigo(),
                'descricao' => $produto->getDescricao(),
                'ativo'     => $ativo,
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(Produto $produto): bool
    {
        $id    = $produto->getId();
        $ativo = $produto->isAtivo() ? 't' : 'f';

        $antes = $this->fetchOne(
            "SELECT codigo, descricao, ativo FROM tbl_produto WHERE produto = $1 AND posto = $2",
            [$id, $this->posto]
        );

        $sql = "
            UPDATE tbl_produto
               SET codigo = $1, descricao = $2, ativo = $3
             WHERE produto = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [
            $produto->getCodigo(),
            $produto->getDescricao(),
            $ativo,
            $id,
            $this->posto,
        ]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_produto',
                (string) $id,
                'update',
                $antes,
                [
                    'codigo'    => $produto->getCodigo(),
                    'descricao' => $produto->getDescricao(),
                    'ativo'     => $ativo,
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function excluir(int $id): bool
    {
        $sql = "DELETE FROM tbl_produto WHERE produto = $1 AND posto = $2";
        $res = $this->execute($sql, [$id, $this->posto]);

        return $res !== false && pg_affected_rows($res) > 0;
    }

    public function buscarPorId(int $id): ?Produto
    {
        $sql = "SELECT produto, codigo, descricao, ativo FROM tbl_produto WHERE produto = $1 AND posto = $2";
        $row = $this->fetchOne($sql, [$id, $this->posto]);

        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorCodigo(string $codigo): ?Produto
    {
        $sql = "SELECT produto, codigo, descricao, ativo FROM tbl_produto WHERE codigo = $1 AND posto = $2";
        $row = $this->fetchOne($sql, [$codigo, $this->posto]);

        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorCodigoEDescricao(string $codigo, string $descricao, ?int $excetoId = null): ?Produto
    {
        $params = [$codigo, $descricao, $this->posto];
        $sql    = "
            SELECT produto, codigo, descricao, ativo
            FROM tbl_produto
            WHERE codigo = $1 AND descricao = $2 AND posto = $3
        ";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND produto <> $4';
        }

        $row = $this->fetchOne($sql, $params);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT produto, codigo, descricao, ativo
            FROM tbl_produto
            WHERE posto = $1
            ORDER BY codigo ASC
            LIMIT 500
        ";

        $rows  = $this->fetchAll($sql, [$this->posto]);
        $lista = [];

        foreach ($rows as $row) {
            $lista[] = $this->tratar($row)->toArray();
        }

        return $lista;
    }

    public function autocomplete(string $termo): array
    {
        $sql = "
            SELECT produto, codigo, descricao
            FROM tbl_produto
            WHERE posto = $1
              AND (descricao ILIKE $2 OR codigo ILIKE $2)
            ORDER BY descricao
            LIMIT 20
        ";

        $rows      = $this->fetchAll($sql, [$this->posto, '%' . trim($termo) . '%']);
        $sugestoes = [];

        foreach ($rows as $row) {
            $sugestoes[] = [
                'label'   => $row['descricao'] . ' (' . $row['codigo'] . ')',
                'value'   => $row['descricao'],
                'produto' => $row['produto'],
                'codigo'  => $row['codigo'],
            ];
        }

        return $sugestoes;
    }

    public function buscarLupa(string $tipo = 'descricao', string $termo = '', bool $somenteAtivos = false): array
    {
        $coluna = $tipo === 'codigo' ? 'codigo' : 'descricao';
        $params = [$this->posto];
        $conds  = ['posto = $1'];

        if ($somenteAtivos) {
            $conds[] = 'ativo IS TRUE';
        }

        $termo = trim($termo);
        if ($termo !== '') {
            $params[] = '%' . $termo . '%';
            $conds[]  = "{$coluna} ILIKE $" . count($params);
        }

        $sql = "
            SELECT produto, codigo, descricao, ativo
            FROM tbl_produto
            WHERE " . implode(' AND ', $conds) . "
            ORDER BY descricao ASC
            LIMIT 100
        ";

        return $this->fetchAll($sql, $params);
    }

    public function produtoTemEstoque(int $produto): bool
    {
        $qtde = $this->fetchValue(
            "SELECT qtde FROM tbl_estoque WHERE produto = $1 AND posto = $2",
            [$produto, $this->posto],
            'qtde'
        );

        return $qtde !== null && (float) $qtde > 0;
    }

    private function tratar(array $row): Produto
    {
        return new Produto([
            'produto'   => $row['produto']   ?? null,
            'codigo'    => $row['codigo']    ?? '',
            'descricao' => $row['descricao'] ?? '',
            'ativo'     => ($row['ativo'] === 't' || $row['ativo'] === true) ? 't' : 'f',
        ], $this->posto);
    }
}
