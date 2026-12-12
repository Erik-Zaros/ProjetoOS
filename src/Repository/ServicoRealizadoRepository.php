<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ServicoRealizado;
use App\Model\LogAuditor;

class ServicoRealizadoRepository extends BaseRepository
{
    public function inserir(ServicoRealizado $servico): ?int
    {
        $ativo      = $servico->isAtivo() ? 't' : 'f';
        $usaEstoque = $servico->usaEstoque() ? 't' : 'f';

        $sql = "
            INSERT INTO tbl_servico_realizado (descricao, ativo, usa_estoque, posto)
            VALUES ($1, $2, $3, $4)
            RETURNING servico_realizado
        ";

        $novoId = $this->fetchValue($sql, [
            $servico->getDescricao(),
            $ativo,
            $usaEstoque,
            $this->posto,
        ], 'servico_realizado');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_servico_realizado',
            (string) $novoId,
            'insert',
            null,
            [
                'descricao'   => $servico->getDescricao(),
                'ativo'       => $ativo,
                'usa_estoque' => $usaEstoque,
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(ServicoRealizado $servico): bool
    {
        $id         = $servico->getId();
        $ativo      = $servico->isAtivo() ? 't' : 'f';
        $usaEstoque = $servico->usaEstoque() ? 't' : 'f';

        $antes = $this->fetchOne(
            "SELECT descricao, ativo, usa_estoque FROM tbl_servico_realizado WHERE servico_realizado = $1 AND posto = $2",
            [$id, $this->posto]
        );

        $sql = "
            UPDATE tbl_servico_realizado
               SET descricao = $1, ativo = $2, usa_estoque = $3
             WHERE servico_realizado = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [
            $servico->getDescricao(),
            $ativo,
            $usaEstoque,
            $id,
            $this->posto,
        ]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_servico_realizado',
                (string) $id,
                'update',
                $antes,
                [
                    'descricao'   => $servico->getDescricao(),
                    'ativo'       => $ativo,
                    'usa_estoque' => $usaEstoque,
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function excluir(int $id): bool
    {
        $sql = "DELETE FROM tbl_servico_realizado WHERE servico_realizado = $1 AND posto = $2";
        $res = $this->execute($sql, [$id, $this->posto]);

        return $res !== false && pg_affected_rows($res) > 0;
    }

    public function buscarPorId(int $id): ?ServicoRealizado
    {
        $sql = "
            SELECT servico_realizado, descricao, ativo, usa_estoque
            FROM tbl_servico_realizado
            WHERE servico_realizado = $1 AND posto = $2
        ";

        $row = $this->fetchOne($sql, [$id, $this->posto]);
        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorDescricao(string $descricao, ?int $excetoId = null): ?ServicoRealizado
    {
        $params = [$descricao, $this->posto];
        $sql    = "
            SELECT servico_realizado, descricao, ativo, usa_estoque
            FROM tbl_servico_realizado
            WHERE descricao = $1 AND posto = $2
        ";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND servico_realizado <> $3';
        }

        $row = $this->fetchOne($sql, $params);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT servico_realizado, descricao, ativo, usa_estoque
            FROM tbl_servico_realizado
            WHERE posto = $1
            ORDER BY descricao ASC
            LIMIT 500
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
            SELECT servico_realizado, descricao, ativo, usa_estoque
            FROM tbl_servico_realizado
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

    public function temVinculoComOs(int $servicoRealizado): bool
    {
        $sql = "
            SELECT 1
            FROM tbl_os_item oi
            INNER JOIN tbl_os o ON o.os = oi.os
            WHERE oi.servico_realizado = $1 AND o.posto = $2
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$servicoRealizado, $this->posto]) !== null;
    }

    public function usaEstoque(int $servicoRealizado): bool
    {
        $val = $this->fetchValue(
            "SELECT usa_estoque FROM tbl_servico_realizado WHERE posto = $1 AND servico_realizado = $2",
            [$this->posto, $servicoRealizado],
            'usa_estoque'
        );

        return $val === 't' || $val === true;
    }

    private function tratar(array $row): ServicoRealizado
    {
        return new ServicoRealizado([
            'servico_realizado' => $row['servico_realizado'] ?? null,
            'descricao'         => $row['descricao']         ?? '',
            'ativo'             => ($row['ativo']       === 't' || $row['ativo']       === true) ? 't' : 'f',
            'usa_estoque'       => ($row['usa_estoque'] === 't' || $row['usa_estoque'] === true) ? 't' : 'f',
        ], $this->posto);
    }
}
