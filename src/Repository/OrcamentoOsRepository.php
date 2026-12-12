<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LogAuditor;
use App\Model\OrcamentoOs;

class OrcamentoOsRepository extends BaseRepository
{
    public function listarPainel(array $filtros = []): array
    {
        $params = [$this->posto];

        $sql = "
            SELECT
                o.os,
                to_char(o.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                COALESCE(o.horas_tecnico, 0) AS horas_tecnico,
                COALESCE(ps.valor_hora, 0) AS valor_hora,
                (
                    SELECT to_char(MAX(oi.data_input), 'DD/MM/YYYY HH24:MI')
                    FROM tbl_os_item oi
                    WHERE oi.os = o.os AND oi.posto = o.posto
                ) AS data_ultima_peca,
                (
                    SELECT COUNT(*)
                    FROM tbl_os_item oi
                    INNER JOIN tbl_servico_realizado sr ON sr.servico_realizado = oi.servico_realizado
                    WHERE oi.os = o.os AND oi.posto = o.posto AND sr.usa_estoque IS TRUE
                ) AS qtde_pecas_estoque,
                (COALESCE(o.horas_tecnico, 0) * COALESCE(ps.valor_hora, 0)) AS valor_mao_obra,
                COALESCE((
                    SELECT SUM(
                        oi.quantidade * COALESCE((
                            SELECT tpi.valor
                            FROM tbl_tabela_preco_item tpi
                            INNER JOIN tbl_tabela_preco tp ON tp.tabela_preco = tpi.tabela_preco
                            WHERE tpi.posto = o.posto
                              AND tpi.peca = oi.peca
                              AND tp.ativo IS TRUE
                            ORDER BY tp.tabela_preco ASC
                            LIMIT 1
                        ), 0)
                    )
                    FROM tbl_os_item oi
                    INNER JOIN tbl_servico_realizado sr ON sr.servico_realizado = oi.servico_realizado
                    WHERE oi.os = o.os AND oi.posto = o.posto AND sr.usa_estoque IS TRUE
                ), 0) AS valor_pecas_estimado,
                CONCAT(p.codigo, ' - ', p.descricao) AS produto,
                o.nome_consumidor
            FROM tbl_os o
            INNER JOIN tbl_posto ps ON ps.posto = o.posto
            INNER JOIN tbl_produto p ON p.produto = o.produto
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.posto = $1
              AND st.codigo = 'aguardando_orcamento'
              AND o.finalizada IS NULL
              AND o.cancelada IS NULL
        ";

        if (!empty($filtros['os'])) {
            $params[] = (int) $filtros['os'];
            $sql .= ' AND o.os = $' . count($params);
        }

        if (!empty($filtros['dataInicio']) && !empty($filtros['dataFim'])) {
            $params[] = $filtros['dataInicio'];
            $idxIni   = count($params);
            $params[] = $filtros['dataFim'];
            $idxFim   = count($params);
            $sql .= " AND o.data_abertura BETWEEN \${$idxIni} AND \${$idxFim}";
        } elseif (!empty($filtros['dataInicio'])) {
            $params[] = $filtros['dataInicio'];
            $sql .= ' AND o.data_abertura >= $' . count($params);
        } elseif (!empty($filtros['dataFim'])) {
            $params[] = $filtros['dataFim'];
            $sql .= ' AND o.data_abertura <= $' . count($params);
        }

        $sql .= ' ORDER BY o.data_abertura ASC, o.os ASC';

        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $maoObra = (float) ($row['valor_mao_obra'] ?? 0);
            $pecas   = (float) ($row['valor_pecas_estimado'] ?? 0);
            $row['valor_total_estimado'] = round($maoObra + $pecas, 2);
        }

        return $rows;
    }

    public function listarPorOs(int $os): array
    {
        $sql = "
            SELECT
                o.orcamento_os,
                o.os,
                o.obs_interno,
                o.tabela_preco,
                tp.codigo AS tabela_codigo,
                tp.descricao AS tabela_descricao,
                o.pecas::text AS pecas_raw,
                o.horas,
                o.valor_hora,
                o.valor,
                o.tipo_desconto,
                o.desconto,
                o.valor_total,
                to_char(o.aprovado, 'DD/MM/YYYY HH24:MI') AS aprovado,
                to_char(o.reprovado, 'DD/MM/YYYY HH24:MI') AS reprovado,
                to_char(o.cancelado, 'DD/MM/YYYY HH24:MI') AS cancelado,
                o.nome_aprovador,
                o.cpf_aprovador,
                o.obs_aprovador,
                o.usuario,
                u.nome AS usuario_nome,
                to_char(o.data_input, 'DD/MM/YYYY HH24:MI') AS data_input
            FROM tbl_orcamento_os o
            LEFT JOIN tbl_tabela_preco tp ON tp.tabela_preco = o.tabela_preco
            LEFT JOIN tbl_usuario u ON u.usuario = o.usuario
            WHERE o.os = $1 AND o.posto = $2
            ORDER BY o.orcamento_os DESC
        ";

        $rows = $this->fetchAll($sql, [$os, $this->posto]);
        foreach ($rows as &$row) {
            $row['pecas_ids'] = $this->parsePgIntArray($row['pecas_raw'] ?? null);
            unset($row['pecas_raw']);
        }

        return $rows;
    }

    public function buscarPorId(int $orcamentoOs): ?array
    {
        $sql = "
            SELECT
                o.orcamento_os,
                o.os,
                o.posto,
                o.obs_interno,
                o.tabela_preco,
                o.pecas::text AS pecas_raw,
                o.horas,
                o.valor_hora,
                o.valor,
                o.tipo_desconto,
                o.desconto,
                o.valor_total,
                o.aprovado,
                o.reprovado,
                o.cancelado,
                o.nome_aprovador,
                o.cpf_aprovador,
                o.obs_aprovador,
                o.usuario
            FROM tbl_orcamento_os o
            WHERE o.orcamento_os = $1 AND o.posto = $2
            LIMIT 1
        ";

        $row = $this->fetchOne($sql, [$orcamentoOs, $this->posto]);
        if (!$row) {
            return null;
        }

        $row['pecas_ids'] = $this->parsePgIntArray($row['pecas_raw'] ?? null);
        unset($row['pecas_raw']);

        return $row;
    }

    public function existePendentePorOs(int $os): bool
    {
        $sql = "
            SELECT 1
            FROM tbl_orcamento_os
            WHERE os = $1
              AND posto = $2
              AND aprovado IS NULL
              AND reprovado IS NULL
              AND cancelado IS NULL
            LIMIT 1
        ";

        return $this->fetchValue($sql, [$os, $this->posto]) !== null;
    }

    public function inserir(OrcamentoOs $orc): ?int
    {
        $sql = "
            INSERT INTO tbl_orcamento_os (
                os, posto, obs_interno, tabela_preco, pecas,
                horas, valor_hora, valor, tipo_desconto, desconto, valor_total, usuario
            )
            VALUES ($1, $2, $3, $4, $5::integer[], $6, $7, $8, $9, $10, $11, $12)
            RETURNING orcamento_os
        ";

        $id = $this->fetchValue($sql, [
            $orc->getOs(),
            $this->posto,
            $orc->getObsInterno(),
            $orc->getTabelaPreco(),
            $orc->getPecasPgArray(),
            $orc->getHoras(),
            $orc->getValorHora(),
            $orc->getValor(),
            $orc->getTipoDesconto(),
            $orc->getDesconto(),
            $orc->getValorTotal(),
            $this->usuario,
        ], 'orcamento_os');

        if ($id === null) {
            return null;
        }

        $id = (int) $id;

        LogAuditor::registrar(
            'tbl_orcamento_os',
            (string) $id,
            'insert',
            null,
            [
                'os'            => $orc->getOs(),
                'tabela_preco'  => $orc->getTabelaPreco(),
                'pecas'         => $orc->getPecas(),
                'horas'         => $orc->getHoras(),
                'valor_hora'    => $orc->getValorHora(),
                'valor'         => $orc->getValor(),
                'tipo_desconto' => $orc->getTipoDesconto(),
                'desconto'      => $orc->getDesconto(),
                'valor_total'   => $orc->getValorTotal(),
                'obs_interno'   => $orc->getObsInterno(),
            ],
            $this->usuario,
            $this->posto
        );

        return $id;
    }

    public function atualizar(OrcamentoOs $orc): bool
    {
        $id    = (int) $orc->getId();
        $antes = $this->buscarPorId($id);

        $sql = "
            UPDATE tbl_orcamento_os
               SET obs_interno = $1,
                   tabela_preco = $2,
                   pecas = $3::integer[],
                   horas = $4,
                   valor_hora = $5,
                   valor = $6,
                   tipo_desconto = $7,
                   desconto = $8,
                   valor_total = $9,
                   usuario = $10
             WHERE orcamento_os = $11 AND posto = $12
        ";

        $res = $this->execute($sql, [
            $orc->getObsInterno(),
            $orc->getTabelaPreco(),
            $orc->getPecasPgArray(),
            $orc->getHoras(),
            $orc->getValorHora(),
            $orc->getValor(),
            $orc->getTipoDesconto(),
            $orc->getDesconto(),
            $orc->getValorTotal(),
            $this->usuario,
            $id,
            $this->posto,
        ]);

        $ok = $res !== false && pg_affected_rows($res) > 0;

        if ($ok && $antes) {
            LogAuditor::registrar(
                'tbl_orcamento_os',
                (string) $id,
                'update',
                [
                    'tabela_preco'  => $antes['tabela_preco'],
                    'pecas'         => $antes['pecas_ids'],
                    'horas'         => $antes['horas'],
                    'valor_hora'    => $antes['valor_hora'],
                    'valor'         => $antes['valor'],
                    'tipo_desconto' => $antes['tipo_desconto'],
                    'desconto'      => $antes['desconto'],
                    'valor_total'   => $antes['valor_total'],
                    'obs_interno'   => $antes['obs_interno'],
                ],
                [
                    'tabela_preco'  => $orc->getTabelaPreco(),
                    'pecas'         => $orc->getPecas(),
                    'horas'         => $orc->getHoras(),
                    'valor_hora'    => $orc->getValorHora(),
                    'valor'         => $orc->getValor(),
                    'tipo_desconto' => $orc->getTipoDesconto(),
                    'desconto'      => $orc->getDesconto(),
                    'valor_total'   => $orc->getValorTotal(),
                    'obs_interno'   => $orc->getObsInterno(),
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function registrarDecisao(
        int $id,
        string $decisao,
        ?string $nomeAprovador,
        ?string $cpfAprovador,
        ?string $obsAprovador,
        ?int $usuarioLog = null
    ): bool {
        $antes = $this->buscarPorId($id);
        if (!$antes) {
            return false;
        }

        $camposStatus = match ($decisao) {
            'aprovar'  => 'aprovado = NOW(), reprovado = NULL, cancelado = NULL',
            'reprovar' => 'reprovado = NOW(), aprovado = NULL, cancelado = NULL',
            'cancelar' => 'cancelado = NOW(), aprovado = NULL',
            default    => throw new \InvalidArgumentException('Decisão inválida.'),
        };

        $sql = "
            UPDATE tbl_orcamento_os
               SET {$camposStatus},
                   nome_aprovador = $1,
                   cpf_aprovador = $2,
                   obs_aprovador = $3
             WHERE orcamento_os = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [
            $nomeAprovador,
            $cpfAprovador,
            $obsAprovador,
            $id,
            $this->posto,
        ]);

        $ok = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            $depois = $this->buscarPorId($id);
            LogAuditor::registrar(
                'tbl_orcamento_os',
                (string) $id,
                'update',
                [
                    'aprovado'       => $antes['aprovado'],
                    'reprovado'      => $antes['reprovado'],
                    'cancelado'      => $antes['cancelado'],
                    'nome_aprovador' => $antes['nome_aprovador'],
                    'cpf_aprovador'  => $antes['cpf_aprovador'],
                    'obs_aprovador'  => $antes['obs_aprovador'],
                ],
                [
                    'aprovado'       => $depois['aprovado'] ?? null,
                    'reprovado'      => $depois['reprovado'] ?? null,
                    'cancelado'      => $depois['cancelado'] ?? null,
                    'nome_aprovador' => $depois['nome_aprovador'] ?? null,
                    'cpf_aprovador'  => $depois['cpf_aprovador'] ?? null,
                    'obs_aprovador'  => $depois['obs_aprovador'] ?? null,
                ],
                $usuarioLog ?? $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    private function parsePgIntArray(?string $raw): array
    {
        if ($raw === null) {
            return [];
        }

        $limpo = trim($raw, '{} ');
        if ($limpo === '') {
            return [];
        }

        return array_values(array_filter(array_map('intval', explode(',', $limpo)), fn($v) => $v > 0));
    }
}
