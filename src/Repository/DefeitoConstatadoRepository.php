<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\DefeitoConstatado;
use App\Model\LogAuditor;

class DefeitoConstatadoRepository extends BaseRepository
{
    public function inserir(DefeitoConstatado $defeito): ?int
    {
        $ativo = $defeito->isAtivo() ? 't' : 'f';

        $sql = "
            INSERT INTO tbl_defeito_constatado (codigo, descricao, ativo, posto)
            VALUES ($1, $2, $3, $4)
            RETURNING defeito_constatado
        ";

        $novoId = $this->fetchValue($sql, [
            $defeito->getCodigo(),
            $defeito->getDescricao(),
            $ativo,
            $this->posto,
        ], 'defeito_constatado');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_defeito_constatado',
            (string) $novoId,
            'insert',
            null,
            [
                'codigo'    => $defeito->getCodigo(),
                'descricao' => $defeito->getDescricao(),
                'ativo'     => $ativo,
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(DefeitoConstatado $defeito): bool
    {
        $id    = $defeito->getId();
        $ativo = $defeito->isAtivo() ? 't' : 'f';

        $antes = $this->fetchOne(
            "SELECT codigo, descricao, ativo FROM tbl_defeito_constatado WHERE defeito_constatado = $1 AND posto = $2",
            [$id, $this->posto]
        );

        $sql = "
            UPDATE tbl_defeito_constatado
               SET codigo = $1, descricao = $2, ativo = $3
             WHERE defeito_constatado = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [
            $defeito->getCodigo(),
            $defeito->getDescricao(),
            $ativo,
            $id,
            $this->posto,
        ]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_defeito_constatado',
                (string) $id,
                'update',
                $antes,
                [
                    'codigo'    => $defeito->getCodigo(),
                    'descricao' => $defeito->getDescricao(),
                    'ativo'     => $ativo,
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function buscarPorId(int $id): ?DefeitoConstatado
    {
        $sql = "SELECT defeito_constatado, codigo, descricao, ativo FROM tbl_defeito_constatado WHERE defeito_constatado = $1 AND posto = $2";
        $row = $this->fetchOne($sql, [$id, $this->posto]);

        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorCodigo(string $codigo, ?int $excetoId = null): ?DefeitoConstatado
    {
        $params = [$codigo, $this->posto];
        $sql    = "
            SELECT defeito_constatado, codigo, descricao, ativo
            FROM tbl_defeito_constatado
            WHERE codigo = $1 AND posto = $2
        ";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND defeito_constatado <> $3';
        }

        $row = $this->fetchOne($sql, $params);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT defeito_constatado, codigo, descricao, ativo
            FROM tbl_defeito_constatado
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
            SELECT defeito_constatado, codigo, descricao, ativo
            FROM tbl_defeito_constatado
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

    private function tratar(array $row): DefeitoConstatado
    {
        return new DefeitoConstatado([
            'defeito_constatado' => $row['defeito_constatado'] ?? null,
            'codigo'             => $row['codigo'] ?? '',
            'descricao'          => $row['descricao'] ?? '',
            'ativo'              => ($row['ativo'] === 't' || $row['ativo'] === true) ? 't' : 'f',
        ], $this->posto);
    }
}
