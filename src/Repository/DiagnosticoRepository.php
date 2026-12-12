<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LogAuditor;

class DiagnosticoRepository extends BaseRepository
{
    public function listarPorOs(int $os): array
    {
        $sql = "
            SELECT
                d.diagnostico,
                d.os,
                d.defeito_constatado,
                dc.codigo,
                dc.descricao,
                to_char(d.data_input, 'DD/MM/YYYY HH24:MI') AS data_input
            FROM tbl_diagnostico d
            INNER JOIN tbl_defeito_constatado dc ON dc.defeito_constatado = d.defeito_constatado
            WHERE d.os = $1
              AND d.posto = $2
            ORDER BY dc.descricao ASC, d.diagnostico ASC
        ";

        return $this->fetchAll($sql, [$os, $this->posto]);
    }

    public function buscarPorId(int $diagnostico, int $os): ?array
    {
        $sql = "
            SELECT d.diagnostico, d.os, d.defeito_constatado, dc.codigo, dc.descricao
            FROM tbl_diagnostico d
            INNER JOIN tbl_defeito_constatado dc ON dc.defeito_constatado = d.defeito_constatado
            WHERE d.diagnostico = $1 AND d.os = $2 AND d.posto = $3
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$diagnostico, $os, $this->posto]);
    }

    public function existe(int $os, int $defeitoConstatado): bool
    {
        $sql = "
            SELECT 1
            FROM tbl_diagnostico
            WHERE os = $1 AND defeito_constatado = $2 AND posto = $3
            LIMIT 1
        ";

        return $this->fetchValue($sql, [$os, $defeitoConstatado, $this->posto]) !== null;
    }

    public function inserir(int $os, int $defeitoConstatado): ?int
    {
        $sql = "
            INSERT INTO tbl_diagnostico (os, posto, defeito_constatado)
            VALUES ($1, $2, $3)
            RETURNING diagnostico
        ";

        $id = $this->fetchValue($sql, [$os, $this->posto, $defeitoConstatado], 'diagnostico');
        if ($id === null) {
            return null;
        }

        $id = (int) $id;

        LogAuditor::registrar(
            'tbl_diagnostico',
            (string) $os,
            'insert',
            null,
            [
                'diagnostico'        => $id,
                'os'                 => $os,
                'defeito_constatado' => $defeitoConstatado,
            ],
            $this->usuario,
            $this->posto
        );

        return $id;
    }

    public function remover(int $diagnostico, int $os): bool
    {
        $antes = $this->buscarPorId($diagnostico, $os);
        if (!$antes) {
            return false;
        }

        $sql = "DELETE FROM tbl_diagnostico WHERE diagnostico = $1 AND os = $2 AND posto = $3";
        $res = $this->execute($sql, [$diagnostico, $os, $this->posto]);
        $ok  = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_diagnostico',
                (string) $os,
                'delete',
                $antes,
                null,
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }
}
