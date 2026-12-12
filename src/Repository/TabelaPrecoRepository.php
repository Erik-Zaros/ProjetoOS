<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\TabelaPreco;
use App\Model\LogAuditor;

class TabelaPrecoRepository extends BaseRepository
{
    public function inserir(TabelaPreco $tabela): ?int
    {
        $ativo = $tabela->isAtivo() ? 't' : 'f';

        $sql = "
            INSERT INTO tbl_tabela_preco (codigo, descricao, ativo, posto)
            VALUES ($1, $2, $3, $4)
            RETURNING tabela_preco
        ";

        $novoId = $this->fetchValue($sql, [
            $tabela->getCodigo(),
            $tabela->getDescricao(),
            $ativo,
            $this->posto,
        ], 'tabela_preco');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_tabela_preco',
            (string) $novoId,
            'insert',
            null,
            [
                'codigo'    => $tabela->getCodigo(),
                'descricao' => $tabela->getDescricao(),
                'ativo'     => $ativo,
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(TabelaPreco $tabela): bool
    {
        $id    = $tabela->getId();
        $ativo = $tabela->isAtivo() ? 't' : 'f';

        $antes = $this->fetchOne(
            "SELECT codigo, descricao, ativo FROM tbl_tabela_preco WHERE tabela_preco = $1 AND posto = $2",
            [$id, $this->posto]
        );

        $sql = "
            UPDATE tbl_tabela_preco
               SET codigo = $1, descricao = $2, ativo = $3
             WHERE tabela_preco = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [
            $tabela->getCodigo(),
            $tabela->getDescricao(),
            $ativo,
            $id,
            $this->posto,
        ]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_tabela_preco',
                (string) $id,
                'update',
                $antes,
                [
                    'codigo'    => $tabela->getCodigo(),
                    'descricao' => $tabela->getDescricao(),
                    'ativo'     => $ativo,
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function buscarPorId(int $id): ?TabelaPreco
    {
        $sql = "SELECT tabela_preco, codigo, descricao, ativo FROM tbl_tabela_preco WHERE tabela_preco = $1 AND posto = $2";
        $row = $this->fetchOne($sql, [$id, $this->posto]);

        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorCodigo(string $codigo, ?int $excetoId = null): ?TabelaPreco
    {
        $params = [$codigo, $this->posto];
        $sql    = "
            SELECT tabela_preco, codigo, descricao, ativo
            FROM tbl_tabela_preco
            WHERE codigo = $1 AND posto = $2
        ";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND tabela_preco <> $3';
        }

        $row = $this->fetchOne($sql, $params);
        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorDescricaoOuCodigo(string $valor): ?TabelaPreco
    {
        $sql = "
            SELECT tabela_preco, codigo, descricao, ativo
            FROM tbl_tabela_preco
            WHERE posto = $1
              AND (LOWER(trim(descricao)) = LOWER(trim($2)) OR LOWER(trim(codigo)) = LOWER(trim($2)))
            LIMIT 1
        ";

        $row = $this->fetchOne($sql, [$this->posto, $valor]);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT tabela_preco, codigo, descricao, ativo
            FROM tbl_tabela_preco
            WHERE posto = $1
            ORDER BY codigo ASC
        ";

        $rows  = $this->fetchAll($sql, [$this->posto]);
        $lista = [];

        foreach ($rows as $row) {
            $lista[] = $this->tratar($row)->toArray();
        }

        return $lista;
    }

    public function listarAtivos(): array
    {
        $sql = "
            SELECT tabela_preco, codigo, descricao, ativo
            FROM tbl_tabela_preco
            WHERE posto = $1
              AND ativo IS TRUE
            ORDER BY descricao ASC
        ";

        $rows  = $this->fetchAll($sql, [$this->posto]);
        $lista = [];

        foreach ($rows as $row) {
            $lista[] = $this->tratar($row)->toArray();
        }

        return $lista;
    }

    private function tratar(array $row): TabelaPreco
    {
        return new TabelaPreco([
            'tabela_preco' => $row['tabela_preco'] ?? null,
            'codigo'       => $row['codigo'] ?? '',
            'descricao'    => $row['descricao'] ?? '',
            'ativo'        => ($row['ativo'] === 't' || $row['ativo'] === true) ? 't' : 'f',
        ], $this->posto);
    }
}
