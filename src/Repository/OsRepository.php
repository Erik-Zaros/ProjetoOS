<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LogAuditor;
use App\Model\Os;

class OsRepository extends BaseRepository
{
    public function inserir(Os $os, int $clienteId): int
    {
        $sql = "
            INSERT INTO tbl_os (
                data_abertura, nome_consumidor, cpf_consumidor, produto, cliente, posto,
                cep_consumidor, endereco_consumidor, bairro_consumidor, numero_consumidor,
                cidade_consumidor, estado_consumidor, nota_fiscal, tecnico, tipo_atendimento,
                data_conserto, defeito_reclamado, horas_tecnico
            )
            VALUES (
                $1, $2, $3, $4, $5, $6,
                $7, $8, $9, $10,
                $11, $12, $13, $14, $15,
                $16, $17, $18
            )
            RETURNING os
        ";

        $params = [
            $os->getDataAbertura(),
            $os->getNomeConsumidor(),
            $os->getCpfConsumidor(),
            $os->getProduto(),
            $clienteId,
            $this->posto,
            $os->getCepConsumidor(),
            $os->getEnderecoConsumidor(),
            $os->getBairroConsumidor(),
            $os->getNumeroConsumidor(),
            $os->getCidadeConsumidor(),
            $os->getEstadoConsumidor(),
            $os->getNotaFiscal(),
            $os->getTecnico(),
            $os->getTipoAtendimento(),
            $os->getDataConserto(),
            $os->getDefeitoReclamado(),
            $os->getHorasTecnico(),
        ];

        $osId = $this->fetchValue($sql, $params, 'os');
        if ($osId === null) {
            throw new \RuntimeException('Erro ao cadastrar OS.');
        }

        $osId = (int) $osId;

        LogAuditor::registrar(
            'tbl_os',
            (string) $osId,
            'insert',
            null,
            [
                'data_abertura'       => $os->getDataAbertura(),
                'nome_consumidor'     => $os->getNomeConsumidor(),
                'cpf_consumidor'      => $os->getCpfConsumidor(),
                'produto'             => $os->getProduto(),
                'nota_fiscal'         => $os->getNotaFiscal(),
                'tecnico'             => $os->getTecnico(),
                'tipo_atendimento'    => $os->getTipoAtendimento(),
                'data_conserto'       => $os->getDataConserto(),
                'defeito_reclamado'   => $os->getDefeitoReclamado(),
                'horas_tecnico'       => $os->getHorasTecnico(),
            ],
            $this->usuario,
            $this->posto
        );

        return $osId;
    }

    public function atualizar(Os $osObj, int $clienteId): bool
    {
        $osId  = (int) $osObj->getId();
        $antes = $this->buscarDadosAuditoria($osId);

        $sql = "
            UPDATE tbl_os SET
                data_abertura = $1,
                nome_consumidor = $2,
                cpf_consumidor = $3,
                produto = $4,
                cliente = $5,
                cep_consumidor = $6,
                endereco_consumidor = $7,
                bairro_consumidor = $8,
                numero_consumidor = $9,
                cidade_consumidor = $10,
                estado_consumidor = $11,
                nota_fiscal = $12,
                tecnico = $13,
                tipo_atendimento = $14,
                data_conserto = $15,
                defeito_reclamado = $16,
                horas_tecnico = $17
            WHERE os = $18 AND posto = $19
        ";

        $params = [
            $osObj->getDataAbertura(),
            $osObj->getNomeConsumidor(),
            $osObj->getCpfConsumidor(),
            $osObj->getProduto(),
            $clienteId,
            $osObj->getCepConsumidor(),
            $osObj->getEnderecoConsumidor(),
            $osObj->getBairroConsumidor(),
            $osObj->getNumeroConsumidor(),
            $osObj->getCidadeConsumidor(),
            $osObj->getEstadoConsumidor(),
            $osObj->getNotaFiscal(),
            $osObj->getTecnico(),
            $osObj->getTipoAtendimento(),
            $osObj->getDataConserto(),
            $osObj->getDefeitoReclamado(),
            $osObj->getHorasTecnico(),
            $osId,
            $this->posto,
        ];

        $res = $this->execute($sql, $params);
        if (!$res) {
            throw new \RuntimeException('Erro ao atualizar OS.');
        }

        $depois = $this->buscarDadosAuditoria($osId);
        LogAuditor::registrar(
            'tbl_os',
            (string) $osId,
            'update',
            $antes,
            $depois,
            $this->usuario,
            $this->posto
        );

        return pg_affected_rows($res) >= 0;
    }

    public function finalizar(int $os): bool
    {
        $antes = $this->buscarDadosAuditoria($os);
        $sql   = "UPDATE tbl_os SET finalizada = NOW() WHERE os = $1 AND posto = $2";
        $res   = $this->execute($sql, [$os, $this->posto]);
        $ok    = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_os',
                (string) $os,
                'update',
                $antes,
                $this->buscarDadosAuditoria($os),
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function cancelar(int $os): bool
    {
        $antes = $this->buscarDadosAuditoria($os);
        $sql   = "UPDATE tbl_os SET cancelada = NOW() WHERE os = $1 AND posto = $2";
        $res   = $this->execute($sql, [$os, $this->posto]);
        $ok    = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_os',
                (string) $os,
                'update',
                $antes,
                $this->buscarDadosAuditoria($os),
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function consertar(int $os): bool
    {
        $antes = $this->buscarDadosAuditoria($os);
        $sql   = "UPDATE tbl_os SET data_conserto = CURRENT_DATE WHERE os = $1 AND posto = $2";
        $res   = $this->execute($sql, [$os, $this->posto]);
        $ok    = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_os',
                (string) $os,
                'update',
                $antes,
                $this->buscarDadosAuditoria($os),
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function atualizarStatusBanco(int $os): ?int
    {
        $val = $this->fetchValue("SELECT fn_os_status($1) AS status_os", [$os], 'status_os');
        return $val !== null ? (int) $val : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT os.os,
                   os.nome_consumidor AS cliente,
                   os.cpf_consumidor AS cpf,
                   to_char(os.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                   os.status_os,
                   COALESCE(st.codigo, 'aguardando_analise') AS status_codigo,
                   COALESCE(st.descricao, 'Aguardando Análise') AS status_descricao,
                   os.finalizada,
                   os.cancelada,
                   os.data_conserto,
                   os.horas_tecnico,
                   CONCAT(p.codigo, ' - ', p.descricao) AS produto
            FROM tbl_os os
            INNER JOIN tbl_produto p ON os.produto = p.produto
            LEFT JOIN tbl_status_os st ON st.status_os = os.status_os
            WHERE os.posto = $1
            ORDER BY os.os DESC
        ";

        return $this->fetchAll($sql, [$this->posto]);
    }

    public function filtrarOrdens(array $filtros): array
    {
        $params = [$this->posto];

        $sql = "
            SELECT
                os.os,
                os.nome_consumidor AS cliente,
                os.cpf_consumidor AS cpf,
                CONCAT(p.codigo, ' - ', p.descricao) AS produto,
                to_char(os.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                os.status_os,
                COALESCE(st.codigo, 'aguardando_analise') AS status_codigo,
                COALESCE(st.descricao, 'Aguardando Análise') AS status_descricao,
                os.finalizada,
                os.cancelada,
                os.data_conserto,
                os.horas_tecnico
            FROM tbl_os os
            INNER JOIN tbl_produto p ON os.produto = p.produto
            LEFT JOIN tbl_status_os st ON st.status_os = os.status_os
            WHERE os.posto = $1
        ";

        if (!empty($filtros['os'])) {
            $params[] = (int) $filtros['os'];
            $sql .= ' AND os.os = $' . count($params);
        }

        if (!empty($filtros['nomeCliente'])) {
            $params[] = '%' . $filtros['nomeCliente'] . '%';
            $sql .= ' AND os.nome_consumidor ILIKE $' . count($params);
        }

        if (!empty($filtros['dataInicio']) && !empty($filtros['dataFim'])) {
            $params[] = $filtros['dataInicio'];
            $idxIni   = count($params);
            $params[] = $filtros['dataFim'];
            $idxFim   = count($params);
            $sql .= " AND os.data_abertura BETWEEN \${$idxIni} AND \${$idxFim}";
        }

        if (!empty($filtros['status_os'])) {
            $params[] = (int) $filtros['status_os'];
            $sql .= ' AND os.status_os = $' . count($params);
        }

        if (!empty($filtros['status_codigo'])) {
            $params[] = (string) $filtros['status_codigo'];
            $sql .= ' AND st.codigo = $' . count($params);
        }

        $sql .= " ORDER BY os.os DESC";

        return $this->fetchAll($sql, $params);
    }

    public function painelTecnico(?int $tecnicoId = null): array
    {
        $params = [$this->posto];
        $filtroTecnico = '';

        if ($tecnicoId !== null && $tecnicoId > 0) {
            $params[]      = $tecnicoId;
            $filtroTecnico = ' AND os.tecnico = $' . count($params);
        }

        $sql = "
            SELECT
                os.os,
                to_char(os.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                GREATEST(0, (CURRENT_DATE - os.data_abertura)) AS dias_aberta,
                CONCAT(p.codigo, ' - ', p.descricao) AS produto,
                os.defeito_reclamado,
                os.data_conserto,
                os.horas_tecnico,
                COALESCE(u.nome, 'Não atribuído') AS tecnico_nome,
                os.status_os,
                COALESCE(st.codigo, 'aguardando_analise') AS status_codigo,
                COALESCE(st.descricao, 'Aguardando Análise') AS status_descricao,
                (SELECT COUNT(*) FROM tbl_os_item oi WHERE oi.os = os.os AND oi.posto = os.posto) AS qtde_pecas,
                (SELECT COUNT(*) FROM tbl_diagnostico dg WHERE dg.os = os.os AND dg.posto = os.posto) AS qtde_diagnosticos,
                CASE
                    WHEN st.codigo = 'aguardando_analise' THEN 1
                    WHEN st.codigo = 'aguardando_conserto' THEN 2
                    ELSE 3
                END AS prioridade
            FROM tbl_os os
            INNER JOIN tbl_produto p ON p.produto = os.produto
            LEFT JOIN tbl_status_os st ON st.status_os = os.status_os
            LEFT JOIN tbl_usuario u ON u.usuario = os.tecnico
            WHERE os.posto = $1
              AND os.finalizada IS NULL
              AND os.cancelada IS NULL
              AND COALESCE(st.codigo, 'aguardando_analise') IN ('aguardando_analise', 'aguardando_conserto')
              {$filtroTecnico}
            ORDER BY prioridade ASC, os.data_abertura ASC, os.os ASC
        ";

        return $this->fetchAll($sql, $params);
    }

    public function buscarPorId(int $os): ?array
    {
        $sql = "
            SELECT os.os,
                   os.data_abertura,
                   to_char(os.data_input, 'DD/MM/YYYY HH24:MI') AS data_input,
                   os.nome_consumidor,
                   os.cpf_consumidor,
                   os.produto,
                   p.codigo AS produto_codigo,
                   p.descricao AS produto_descricao,
                   os.cep_consumidor,
                   os.endereco_consumidor,
                   os.bairro_consumidor,
                   os.numero_consumidor,
                   os.cidade_consumidor,
                   os.estado_consumidor,
                   os.nota_fiscal,
                   os.tecnico,
                   os.tipo_atendimento,
                   os.data_conserto,
                   os.defeito_reclamado,
                   COALESCE(os.horas_tecnico, 0) AS horas_tecnico,
                   os.status_os,
                   COALESCE(st.codigo, 'aguardando_analise') AS status_codigo,
                   COALESCE(st.descricao, 'Aguardando Análise') AS status_descricao,
                   os.finalizada,
                   os.cancelada
            FROM tbl_os os
            INNER JOIN tbl_produto p ON os.produto = p.produto
            LEFT JOIN tbl_status_os st ON st.status_os = os.status_os
            WHERE os.os = $1
              AND os.posto = $2
        ";

        return $this->fetchOne($sql, [$os, $this->posto]);
    }

    public function osPress(int $os): ?array
    {
        $sql = "
            SELECT
                os.os,
                to_char(os.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                to_char(os.data_input, 'DD/MM/YYYY HH24:MI') AS data_input,
                to_char(os.data_conserto, 'DD/MM/YYYY') AS data_conserto,
                to_char(os.finalizada, 'DD/MM/YYYY HH24:MI') AS finalizada,
                to_char(os.cancelada, 'DD/MM/YYYY HH24:MI') AS cancelada,
                os.defeito_reclamado,
                COALESCE(os.horas_tecnico, 0) AS horas_tecnico,
                os.nome_consumidor,
                os.cpf_consumidor,
                os.cep_consumidor,
                os.endereco_consumidor,
                os.bairro_consumidor,
                os.numero_consumidor,
                os.cidade_consumidor,
                os.estado_consumidor,
                os.nota_fiscal,
                CONCAT(p.codigo, ' - ', p.descricao) AS produto_codigo_descricao,
                os.status_os,
                COALESCE(st.codigo, 'aguardando_analise') AS status_codigo,
                COALESCE(st.descricao, 'Aguardando Análise') AS status_descricao,
                u.nome AS tecnico,
                t.descricao AS tipo_atendimento
            FROM tbl_os os
            INNER JOIN tbl_produto p ON os.produto = p.produto
            LEFT JOIN tbl_status_os st ON st.status_os = os.status_os
            LEFT JOIN tbl_tipo_atendimento t ON t.tipo_atendimento = os.tipo_atendimento
            LEFT JOIN tbl_usuario u ON u.usuario = os.tecnico
            WHERE os.os = $1 AND os.posto = $2
        ";

        $dados = $this->fetchOne($sql, [$os, $this->posto]);
        if (!$dados) {
            return null;
        }

        $sqlItens = "
            SELECT i.os_item, i.peca, i.quantidade, i.usou_estoque,
                   to_char(i.data_input, 'DD/MM/YYYY HH24:MI') AS data_input,
                   p.codigo, p.descricao,
                   s.descricao AS descricao_servico_realizado,
                   COALESCE(s.usa_estoque, FALSE) AS usa_estoque
            FROM tbl_os_item i
            INNER JOIN tbl_peca p ON p.peca = i.peca
            LEFT JOIN tbl_servico_realizado s ON s.servico_realizado = i.servico_realizado
            WHERE i.os = $1 AND i.posto = $2
            ORDER BY p.descricao ASC
        ";

        $sqlDiagnosticos = "
            SELECT d.diagnostico, d.defeito_constatado, dc.codigo, dc.descricao,
                   to_char(d.data_input, 'DD/MM/YYYY HH24:MI') AS data_input
            FROM tbl_diagnostico d
            INNER JOIN tbl_defeito_constatado dc ON dc.defeito_constatado = d.defeito_constatado
            WHERE d.os = $1 AND d.posto = $2
            ORDER BY dc.descricao ASC
        ";

        $sqlOrcamentos = "
            SELECT o.orcamento_os, o.os, o.obs_interno, o.tabela_preco,
                   tp.descricao AS tabela_preco_descricao,
                   o.horas, o.valor_hora, o.valor, o.tipo_desconto, o.desconto, o.valor_total,
                   to_char(o.aprovado, 'DD/MM/YYYY HH24:MI') AS aprovado,
                   to_char(o.reprovado, 'DD/MM/YYYY HH24:MI') AS reprovado,
                   to_char(o.cancelado, 'DD/MM/YYYY HH24:MI') AS cancelado,
                   o.nome_aprovador, o.cpf_aprovador, o.obs_aprovador,
                   to_char(o.data_input, 'DD/MM/YYYY HH24:MI') AS data_input,
                   u.nome AS usuario_nome
            FROM tbl_orcamento_os o
            LEFT JOIN tbl_tabela_preco tp ON tp.tabela_preco = o.tabela_preco
            LEFT JOIN tbl_usuario u ON u.usuario = o.usuario
            WHERE o.os = $1 AND o.posto = $2
            ORDER BY o.orcamento_os DESC
        ";

        $dados['pecas']            = $this->fetchAll($sqlItens, [$os, $this->posto]);
        $dados['diagnosticos']     = $this->fetchAll($sqlDiagnosticos, [$os, $this->posto]);
        $dados['orcamentos']       = $this->fetchAll($sqlOrcamentos, [$os, $this->posto]);
        $dados['historico_status'] = $this->buscarHistoricoStatus($os);

        return $dados;
    }

    public function buscarHistoricoStatus(int $os): array
    {
        $sql = "
            SELECT h.os_status_historico,
                   h.origem,
                   to_char(h.data, 'DD/MM/YYYY HH24:MI:SS') AS data,
                   s.codigo,
                   s.descricao
            FROM tbl_os_status_historico h
            INNER JOIN tbl_status_os s ON s.status_os = h.status_os
            INNER JOIN tbl_os o ON o.os = h.os
            WHERE h.os = $1 AND o.posto = $2
            ORDER BY h.data ASC, h.os_status_historico ASC
        ";

        return $this->fetchAll($sql, [$os, $this->posto]);
    }

    public function listarStatus(): array
    {
        $sql = "SELECT status_os, codigo, descricao FROM tbl_status_os ORDER BY status_os ASC";
        return $this->fetchAll($sql);
    }

    private function buscarDadosAuditoria(int $os): ?array
    {
        $sql = "
            SELECT os, data_abertura, nome_consumidor, cpf_consumidor, produto,
                   nota_fiscal, tecnico, tipo_atendimento, data_conserto,
                   defeito_reclamado, horas_tecnico, status_os, finalizada, cancelada
            FROM tbl_os
            WHERE os = $1 AND posto = $2
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$os, $this->posto]);
    }
}
