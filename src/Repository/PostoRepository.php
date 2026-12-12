<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LogAuditor;
use App\Model\Posto;

class PostoRepository extends BaseRepository
{
    public function buscarPorId(int $postoId): ?Posto
    {
        $sql = "
            SELECT posto, nome, ativo, modulo
            FROM tbl_posto
            WHERE posto = $1
            LIMIT 1
        ";

        $row = $this->fetchOne($sql, [$postoId]);
        return $row ? $this->tratar($row) : null;
    }

    public function buscarValorHora(int $postoId): float
    {
        $val = $this->fetchValue(
            "SELECT COALESCE(valor_hora, 0) AS valor_hora FROM tbl_posto WHERE posto = $1 LIMIT 1",
            [$postoId],
            'valor_hora'
        );

        return $val !== null ? (float) $val : 0.0;
    }

    public function atualizarValorHora(int $postoId, float $valorHora): bool
    {
        $antes = $this->buscarValorHora($postoId);

        $sql = "
            UPDATE tbl_posto
               SET valor_hora = $1
             WHERE posto = $2
        ";

        $res = $this->execute($sql, [$valorHora, $postoId]);
        $ok  = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_posto',
                (string) $postoId,
                'update',
                ['valor_hora' => $antes],
                ['valor_hora' => $valorHora],
                $this->usuario,
                $postoId
            );
        }

        return $ok;
    }

    public function buscarNome(int $postoId): ?string
    {
        $sql = "
            SELECT trim(upper(fn_retira_especiais(nome))) AS nome_posto
            FROM tbl_posto
            WHERE posto = $1
            LIMIT 1
        ";

        $nome = $this->fetchValue($sql, [$postoId], 'nome_posto');
        return $nome !== null ? (string) $nome : null;
    }

    public function usaModulo(int $postoId, string $modulo): bool
    {
        $sql = "
            SELECT 1
            FROM tbl_posto
            WHERE posto = $1
              AND (
                  (modulo->$2->>'ativo')::boolean IS TRUE
                  OR trim(modulo->>$2) = 't'
              )
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$postoId, $modulo]) !== null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT posto, nome, ativo, modulo
            FROM tbl_posto
            ORDER BY nome
        ";

        $rows   = $this->fetchAll($sql);
        $postos = [];

        foreach ($rows as $row) {
            $postos[] = $this->tratar($row)->toArray();
        }

        return $postos;
    }

    private function tratar(array $row): Posto
    {
        return new Posto([
            'posto'  => $row['posto'] ?? null,
            'nome'   => $row['nome'] ?? '',
            'ativo'  => $row['ativo'] ?? false,
            'modulo' => $row['modulo'] ?? [],
        ]);
    }
}
