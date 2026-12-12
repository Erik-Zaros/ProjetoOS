<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Peca;
use App\Model\LogAuditor;

class PecaRepository extends BaseRepository
{
    public function inserir(Peca $peca): ?int
    {
        $ativo = $peca->isAtivo() ? 't' : 'f';

        $sql = "
            INSERT INTO tbl_peca (codigo, descricao, ativo, posto)
            VALUES ($1, $2, $3, $4)
            RETURNING peca
        ";

        $novoId = $this->fetchValue($sql, [
            $peca->getCodigo(),
            $peca->getDescricao(),
            $ativo,
            $this->posto,
        ], 'peca');

        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_peca',
            (string) $novoId,
            'insert',
            null,
            [
                'codigo'    => $peca->getCodigo(),
                'descricao' => $peca->getDescricao(),
                'ativo'     => $ativo,
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(Peca $peca): bool
    {
        $id    = $peca->getId();
        $ativo = $peca->isAtivo() ? 't' : 'f';

        $antes = $this->fetchOne(
            "SELECT codigo, descricao, ativo FROM tbl_peca WHERE peca = $1 AND posto = $2",
            [$id, $this->posto]
        );

        $sql = "
            UPDATE tbl_peca
               SET codigo = $1, descricao = $2, ativo = $3
             WHERE peca = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [
            $peca->getCodigo(),
            $peca->getDescricao(),
            $ativo,
            $id,
            $this->posto,
        ]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_peca',
                (string) $id,
                'update',
                $antes,
                [
                    'codigo'    => $peca->getCodigo(),
                    'descricao' => $peca->getDescricao(),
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
        $sql = "DELETE FROM tbl_peca WHERE peca = $1 AND posto = $2";
        $res = $this->execute($sql, [$id, $this->posto]);

        return $res !== false && pg_affected_rows($res) > 0;
    }

    public function buscarPorId(int $id): ?Peca
    {
        $sql = "SELECT peca, codigo, descricao, ativo FROM tbl_peca WHERE peca = $1 AND posto = $2";
        $row = $this->fetchOne($sql, [$id, $this->posto]);

        return $row ? $this->tratar($row) : null;
    }

    public function buscarCodigoDescricaoPorId(int $peca): ?string
    {
        $val = $this->fetchValue(
            "SELECT concat(codigo, ' - ', descricao) AS nome_peca FROM tbl_peca WHERE peca = $1 AND posto = $2",
            [$peca, $this->posto],
            'nome_peca'
        );

        return $val !== null ? (string) $val : null;
    }

    public function buscarPorCodigo(string $codigo): ?Peca
    {
        $sql = "SELECT peca, codigo, descricao, ativo FROM tbl_peca WHERE codigo = $1 AND posto = $2";
        $row = $this->fetchOne($sql, [$codigo, $this->posto]);

        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorCodigoEDescricao(string $codigo, string $descricao, ?int $excetoId = null): ?Peca
    {
        $params = [$codigo, $descricao, $this->posto];
        $sql    = "
            SELECT peca, codigo, descricao, ativo
            FROM tbl_peca
            WHERE codigo = $1 AND descricao = $2 AND posto = $3
        ";

        if ($excetoId !== null) {
            $params[] = $excetoId;
            $sql     .= ' AND peca <> $4';
        }

        $row = $this->fetchOne($sql, $params);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT peca, codigo, descricao, ativo
            FROM tbl_peca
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
            SELECT peca, codigo, descricao
            FROM tbl_peca
            WHERE posto = $1
              AND (descricao ILIKE $2 OR codigo ILIKE $2)
            ORDER BY descricao
            LIMIT 20
        ";

        $rows      = $this->fetchAll($sql, [$this->posto, '%' . trim($termo) . '%']);
        $sugestoes = [];

        foreach ($rows as $row) {
            $sugestoes[] = [
                'label'  => $row['descricao'] . ' (' . $row['codigo'] . ')',
                'value'  => $row['descricao'],
                'peca'   => $row['peca'],
                'codigo' => $row['codigo'],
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
            SELECT peca, codigo, descricao, ativo
            FROM tbl_peca
            WHERE " . implode(' AND ', $conds) . "
            ORDER BY descricao ASC
            LIMIT 100
        ";

        return $this->fetchAll($sql, $params);
    }

    public function pecaTemEstoque(int $peca): bool
    {
        $qtde = $this->fetchValue(
            "SELECT qtde FROM tbl_estoque WHERE peca = $1 AND posto = $2",
            [$peca, $this->posto],
            'qtde'
        );

        return $qtde !== null && (float) $qtde > 0;
    }

    private function tratar(array $row): Peca
    {
        return new Peca([
            'peca'      => $row['peca']      ?? null,
            'codigo'    => $row['codigo']    ?? '',
            'descricao' => $row['descricao'] ?? '',
            'ativo'     => ($row['ativo'] === 't' || $row['ativo'] === true) ? 't' : 'f',
        ], $this->posto);
    }
}
