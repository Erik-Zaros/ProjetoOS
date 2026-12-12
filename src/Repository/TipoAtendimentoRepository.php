<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\TipoAtendimento;
use App\Model\LogAuditor;

class TipoAtendimentoRepository extends BaseRepository
{
    public function inserir(TipoAtendimento $tipo): ?int
    {
        $ativo = $tipo->isAtivo() ? 't' : 'f';

        $sql = "
            INSERT INTO tbl_tipo_atendimento (codigo, descricao, ativo, posto)
            VALUES ($1, $2, $3, $4)
            RETURNING tipo_atendimento
        ";

        $novoId = $this->fetchValue($sql, [
            $tipo->getCodigo(),
            $tipo->getDescricao(),
            $ativo,
            $this->posto,
        ], 'tipo_atendimento');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_tipo_atendimento',
            (string) $novoId,
            'insert',
            null,
            [
                'codigo'    => $tipo->getCodigo(),
                'descricao' => $tipo->getDescricao(),
                'ativo'     => $ativo,
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(TipoAtendimento $tipo): bool
    {
        $id    = $tipo->getId();
        $ativo = $tipo->isAtivo() ? 't' : 'f';

        $antes = $this->fetchOne(
            "SELECT codigo, descricao, ativo FROM tbl_tipo_atendimento WHERE tipo_atendimento = $1 AND posto = $2",
            [$id, $this->posto]
        );

        $sql = "
            UPDATE tbl_tipo_atendimento
               SET codigo = $1, descricao = $2, ativo = $3
             WHERE tipo_atendimento = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [
            $tipo->getCodigo(),
            $tipo->getDescricao(),
            $ativo,
            $id,
            $this->posto,
        ]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_tipo_atendimento',
                (string) $id,
                'update',
                $antes,
                [
                    'codigo'    => $tipo->getCodigo(),
                    'descricao' => $tipo->getDescricao(),
                    'ativo'     => $ativo,
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function buscarPorId(int $id): ?TipoAtendimento
    {
        $sql = "SELECT tipo_atendimento, codigo, descricao, ativo FROM tbl_tipo_atendimento WHERE tipo_atendimento = $1 AND posto = $2";
        $row = $this->fetchOne($sql, [$id, $this->posto]);

        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorCodigo(string $codigo, ?int $excetoId = null): ?TipoAtendimento
    {
        $params = [$codigo, $this->posto];
        $sql    = "
            SELECT tipo_atendimento, codigo, descricao, ativo
            FROM tbl_tipo_atendimento
            WHERE codigo = $1 AND posto = $2
        ";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND tipo_atendimento <> $3';
        }

        $row = $this->fetchOne($sql, $params);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT tipo_atendimento, codigo, descricao, ativo
            FROM tbl_tipo_atendimento
            WHERE posto = $1
            ORDER BY descricao ASC
        ";

        $rows  = $this->fetchAll($sql, [$this->posto]);
        $lista = [];

        foreach ($rows as $row) {
            $lista[] = $this->tratar($row)->toArray();
        }

        return $lista;
    }

    private function tratar(array $row): TipoAtendimento
    {
        return new TipoAtendimento([
            'tipo_atendimento' => $row['tipo_atendimento'] ?? null,
            'codigo'           => $row['codigo']           ?? '',
            'descricao'        => $row['descricao']        ?? '',
            'ativo'            => ($row['ativo'] === 't' || $row['ativo'] === true) ? 't' : 'f',
        ], $this->posto);
    }
}
