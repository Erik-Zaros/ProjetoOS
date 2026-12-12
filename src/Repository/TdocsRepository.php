<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LogAuditor;
use App\Model\Tdocs;

class TdocsRepository extends BaseRepository
{
    public function inserirTemp(Tdocs $tdocs): ?string
    {
        $sql = "
            INSERT INTO tbl_tdocs
                (tipo_anexo, contexto_anexo, hash_temp, nome_original, nome_arquivo,
                 extensao, mime_type, tamanho, caminho, posto, usuario)
            VALUES
                ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11)
            RETURNING tdocs
        ";

        $id = $this->fetchValue($sql, [
            $tdocs->getTipoAnexo(),
            $tdocs->getContextoAnexo(),
            $tdocs->getHashTemp(),
            $tdocs->getNomeOriginal(),
            $tdocs->getNomeArquivo(),
            $tdocs->getExtensao(),
            $tdocs->getMimeType(),
            $tdocs->getTamanho(),
            $tdocs->getCaminho(),
            $this->posto,
            $this->usuario,
        ], 'tdocs');

        if ($id !== null) {
            $idStr = (string) $id;
            LogAuditor::registrar(
                'tbl_tdocs',
                $idStr,
                'insert',
                null,
                [
                    'tdocs'          => $idStr,
                    'tipo_anexo'     => $tdocs->getTipoAnexo(),
                    'contexto_anexo' => $tdocs->getContextoAnexo(),
                    'nome_original'  => $tdocs->getNomeOriginal(),
                    'extensao'       => $tdocs->getExtensao(),
                    'tamanho'        => $tdocs->getTamanho(),
                ],
                $this->usuario,
                $this->posto
            );

            return $idStr;
        }

        return null;
    }

    public function inserirDireto(Tdocs $tdocs): ?string
    {
        $sql = "
            INSERT INTO tbl_tdocs
                (tipo_anexo, contexto_anexo, referencia_id, nome_original, nome_arquivo,
                 extensao, mime_type, tamanho, caminho, posto, usuario)
            VALUES
                ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11)
            RETURNING tdocs
        ";

        $id = $this->fetchValue($sql, [
            $tdocs->getTipoAnexo(),
            $tdocs->getContextoAnexo(),
            $tdocs->getReferenciaId(),
            $tdocs->getNomeOriginal(),
            $tdocs->getNomeArquivo(),
            $tdocs->getExtensao(),
            $tdocs->getMimeType(),
            $tdocs->getTamanho(),
            $tdocs->getCaminho(),
            $this->posto,
            $this->usuario,
        ], 'tdocs');

        if ($id !== null) {
            $idStr = (string) $id;
            $ref   = (string) ($tdocs->getReferenciaId() ?? $idStr);
            LogAuditor::registrar(
                'tbl_tdocs',
                $ref,
                'insert',
                null,
                [
                    'tdocs'          => $idStr,
                    'referencia_id'  => $tdocs->getReferenciaId(),
                    'tipo_anexo'     => $tdocs->getTipoAnexo(),
                    'contexto_anexo' => $tdocs->getContextoAnexo(),
                    'nome_original'  => $tdocs->getNomeOriginal(),
                    'extensao'       => $tdocs->getExtensao(),
                    'tamanho'        => $tdocs->getTamanho(),
                ],
                $this->usuario,
                $this->posto
            );

            return $idStr;
        }

        return null;
    }

    public function buscarPorHashTemp(string $hash, int $contextoAnexo): ?array
    {
        $sql = "
            SELECT tdocs, caminho
            FROM tbl_tdocs
            WHERE hash_temp = $1
              AND contexto_anexo = $2
              AND posto = $3
              AND referencia_id IS NULL
              AND ativo IS TRUE
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$hash, $contextoAnexo, $this->posto]);
    }

    public function listarTodosPorHashTemp(string $hash, int $contextoAnexo): array
    {
        $sql = "
            SELECT tdocs, caminho, obs, nome_original, extensao, tamanho, tipo_anexo
            FROM tbl_tdocs
            WHERE hash_temp = $1
              AND contexto_anexo = $2
              AND posto = $3
              AND referencia_id IS NULL
              AND ativo IS TRUE
            ORDER BY data_input ASC
        ";

        return $this->fetchAll($sql, [$hash, $contextoAnexo, $this->posto]);
    }

    public function atualizarObs(string $tdocsId, array $obs): bool
    {
        $json = json_encode($obs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }

        $sql = "
            UPDATE tbl_tdocs
               SET obs = $1::jsonb
             WHERE tdocs = $2
               AND posto = $3
        ";

        $res = $this->execute($sql, [$json, $tdocsId, $this->posto]);
        return $res !== false;
    }

    public function vincularReferencia(string $tdocsId, string $referenciaId, string $novoCaminho): bool
    {
        $sql = "
            UPDATE tbl_tdocs
               SET referencia_id = $1,
                   hash_temp = NULL,
                   caminho = $2
             WHERE tdocs = $3
               AND posto = $4
        ";

        $res = $this->execute($sql, [$referenciaId, $novoCaminho, $tdocsId, $this->posto]);
        $ok  = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_tdocs',
                $referenciaId,
                'update',
                ['referencia_id' => null, 'tdocs' => $tdocsId],
                ['referencia_id' => $referenciaId, 'tdocs' => $tdocsId],
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function listar(string $referenciaId, int $contextoAnexo): array
    {
        return $this->listarPorReferenciaOuHashTemp($referenciaId, null, $contextoAnexo, 100, 0);
    }

    public function listarPorReferenciaOuHashTemp(
        ?string $referenciaId,
        ?string $hashTemp,
        int $contextoAnexo,
        int $limite = 100,
        int $offset = 0,
        array $tiposVisiveis = [],
        array $tiposOcultos = []
    ): array {
        $refLimpa  = trim((string) $referenciaId);
        $hashLimpo = trim((string) $hashTemp);

        if ($contextoAnexo <= 0 || ($refLimpa === '' && $hashLimpo === '')) {
            return [];
        }

        $limite = max(1, min(500, $limite));
        $offset = max(0, $offset);

        $params = [$refLimpa !== '' ? $refLimpa : $hashLimpo, $contextoAnexo, $this->posto];
        $filtro = $refLimpa !== ''
            ? "d.referencia_id = $1"
            : "d.hash_temp = $1 AND d.referencia_id IS NULL";

        $filtrosTipos = $this->montarFiltroTiposSql($params, $tiposVisiveis, $tiposOcultos);
        $idxLim       = count($params) + 1;
        $idxOff       = count($params) + 2;
        $params[]     = $limite;
        $params[]     = $offset;

        $sql = "
            SELECT d.tdocs,
                   d.nome_original,
                   d.extensao,
                   d.mime_type,
                   d.tamanho,
                   d.referencia_id,
                   d.hash_temp,
                   d.obs,
                   to_char(d.data_input, 'DD/MM/YYYY HH24:MI') AS data_input,
                   ta.tipo_anexo,
                   ta.codigo AS tipo_codigo,
                   ta.descricao AS tipo_descricao,
                   COALESCE(u.nome, '') AS usuario_nome
            FROM tbl_tdocs d
            INNER JOIN tbl_tipo_anexo ta ON d.tipo_anexo = ta.tipo_anexo
            LEFT JOIN tbl_usuario u ON u.usuario = d.usuario
            WHERE {$filtro}
              AND d.contexto_anexo = $2
              AND d.posto = $3
              AND d.ativo IS TRUE
              {$filtrosTipos}
            ORDER BY d.data_input DESC
            LIMIT \${$idxLim} OFFSET \${$idxOff}
        ";

        return $this->fetchAll($sql, $params);
    }

    public function contarAtivos(
        ?string $referenciaId,
        ?string $hashTemp,
        int $contextoAnexo,
        array $tiposVisiveis = [],
        array $tiposOcultos = []
    ): int {
        $refLimpa  = trim((string) $referenciaId);
        $hashLimpo = trim((string) $hashTemp);

        if ($contextoAnexo <= 0 || ($refLimpa === '' && $hashLimpo === '')) {
            return 0;
        }

        $params = [$refLimpa !== '' ? $refLimpa : $hashLimpo, $contextoAnexo, $this->posto];
        $filtro = $refLimpa !== ''
            ? "d.referencia_id = $1"
            : "d.hash_temp = $1 AND d.referencia_id IS NULL";

        $filtrosTipos = $this->montarFiltroTiposSql($params, $tiposVisiveis, $tiposOcultos);

        $sql = "
            SELECT COUNT(*) AS total
            FROM tbl_tdocs d
            INNER JOIN tbl_tipo_anexo ta ON d.tipo_anexo = ta.tipo_anexo
            WHERE {$filtro}
              AND d.contexto_anexo = $2
              AND d.posto = $3
              AND d.ativo IS TRUE
              {$filtrosTipos}
        ";

        return (int) ($this->fetchValue($sql, $params, 'total') ?? 0);
    }

    private function montarFiltroTiposSql(array &$params, array $tiposVisiveis, array $tiposOcultos): string
    {
        $clausulas = '';

        $visiveisLimpos = array_values(array_filter(array_map('strval', $tiposVisiveis), fn(string $v) => $v !== ''));
        if (!empty($visiveisLimpos)) {
            $phs = [];
            foreach ($visiveisLimpos as $codigo) {
                $params[] = $codigo;
                $phs[]    = '$' . count($params);
            }
            $clausulas .= ' AND ta.codigo IN (' . implode(', ', $phs) . ')';
        }

        $ocultosLimpos = array_values(array_filter(array_map('strval', $tiposOcultos), fn(string $v) => $v !== ''));
        if (!empty($ocultosLimpos)) {
            $phs = [];
            foreach ($ocultosLimpos as $codigo) {
                $params[] = $codigo;
                $phs[]    = '$' . count($params);
            }
            $clausulas .= ' AND ta.codigo NOT IN (' . implode(', ', $phs) . ')';
        }

        return $clausulas;
    }

    public function desativar(string $tdocs): bool
    {
        $anterior = $this->buscarParaDownload($tdocs);
        if (!$anterior) {
            return false;
        }

        $sql = "UPDATE tbl_tdocs SET ativo = FALSE WHERE tdocs = $1 AND posto = $2 AND ativo IS TRUE";
        $res = $this->execute($sql, [$tdocs, $this->posto]);
        $ok  = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            $refLog = !empty($anterior['referencia_id']) ? (string) $anterior['referencia_id'] : $tdocs;
            LogAuditor::registrar(
                'tbl_tdocs',
                $refLog,
                'delete',
                [
                    'tdocs'          => $tdocs,
                    'tipo_anexo'     => (int) ($anterior['tipo_anexo'] ?? 0),
                    'nome_original'  => $anterior['nome_original'] ?? '',
                    'ativo'          => 't',
                ],
                [
                    'tdocs' => $tdocs,
                    'ativo' => 'f',
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function buscarParaDownload(string $tdocs): ?array
    {
        $sql = "
            SELECT d.tdocs,
                   d.nome_original,
                   d.extensao,
                   d.caminho,
                   d.mime_type,
                   d.tamanho,
                   d.referencia_id,
                   d.hash_temp,
                   d.obs,
                   d.tipo_anexo,
                   d.contexto_anexo,
                   ta.codigo AS tipo_codigo,
                   ta.descricao AS tipo_descricao
            FROM tbl_tdocs d
            INNER JOIN tbl_tipo_anexo ta ON ta.tipo_anexo = d.tipo_anexo
            WHERE d.tdocs = $1
              AND d.posto = $2
              AND d.ativo IS TRUE
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$tdocs, $this->posto]);
    }

    public function resolverContexto(string|int $contexto): ?array
    {
        if (is_int($contexto) || (is_string($contexto) && ctype_digit($contexto))) {
            $id = (int) $contexto;
            if ($id <= 0) {
                return null;
            }

            $row = $this->fetchOne(
                "SELECT contexto_anexo, codigo, descricao
                 FROM tbl_contexto_anexo
                 WHERE contexto_anexo = $1 AND ativo IS TRUE
                 LIMIT 1",
                [$id]
            );
        } else {
            $codigo = strtolower(trim((string) $contexto));
            if ($codigo === '') {
                return null;
            }

            $row = $this->fetchOne(
                "SELECT contexto_anexo, codigo, descricao
                 FROM tbl_contexto_anexo
                 WHERE LOWER(codigo) = $1 AND ativo IS TRUE
                 LIMIT 1",
                [$codigo]
            );
        }

        if (!$row) {
            return null;
        }

        $row['contexto_anexo'] = (int) $row['contexto_anexo'];
        $row['codigo']         = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string) $row['codigo']) ?? '';
        return $row;
    }

    public function validarTipoAnexoNoContexto(int $tipoAnexo, int $contextoAnexo): ?array
    {
        if ($tipoAnexo <= 0 || $contextoAnexo <= 0) {
            return null;
        }

        return $this->fetchOne(
            "SELECT tipo_anexo, codigo, descricao
             FROM tbl_tipo_anexo
             WHERE tipo_anexo = $1
               AND contexto_anexo = $2
               AND ativo IS TRUE
             LIMIT 1",
            [$tipoAnexo, $contextoAnexo]
        );
    }

    public function buscarCodigoContexto(int $contextoAnexo): string
    {
        $ctx = $this->resolverContexto($contextoAnexo);
        return $ctx ? (string) $ctx['codigo'] : '';
    }

    public function obterUltimoErro(): string
    {
        return $this->lastErrorMessage();
    }
}
