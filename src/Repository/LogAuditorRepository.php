<?php

declare(strict_types=1);

namespace App\Repository;

class LogAuditorRepository extends BaseRepository
{
    public function registrar(
        string $tabela,
        string $idRegistro,
        string $acao,
        ?array $antes = null,
        ?array $depois = null
    ): bool {
        $antesJson  = $antes !== null ? json_encode($antes, JSON_UNESCAPED_UNICODE) : null;
        $depoisJson = $depois !== null ? json_encode($depois, JSON_UNESCAPED_UNICODE) : null;

        $sql = "
            INSERT INTO tbl_log_auditor (tabela, id_registro, acao, antes, depois, usuario, posto)
            VALUES ($1, $2, $3, $4, $5, $6, $7)
        ";

        $res = $this->execute($sql, [
            $tabela,
            $idRegistro,
            $acao,
            $antesJson,
            $depoisJson,
            $this->usuario,
            $this->posto,
        ]);

        return $res !== false;
    }

    public function buscarPorRegistro(string $tabela, string $idRegistro): array
    {
        $sql = "
            SELECT
                tbl_log_auditor.acao,
                tbl_log_auditor.antes,
                tbl_log_auditor.depois,
                to_char(tbl_log_auditor.data_log, 'DD/MM/YYYY HH24:MI') AS data_log,
                tbl_usuario.nome AS usuario_nome
            FROM tbl_log_auditor
            LEFT JOIN tbl_usuario ON tbl_usuario.usuario = tbl_log_auditor.usuario
            WHERE tbl_log_auditor.tabela = $1
              AND tbl_log_auditor.id_registro = $2
              AND tbl_log_auditor.posto = $3
            ORDER BY tbl_log_auditor.data_log DESC
        ";

        return $this->fetchAll($sql, [$tabela, $idRegistro, $this->posto]);
    }

    public function resolverDescricao(string $sql, array $params): ?string
    {
        $val = $this->fetchValue($sql, $params);
        return $val !== null ? (string) $val : null;
    }
}
