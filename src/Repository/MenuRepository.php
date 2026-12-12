<?php

declare(strict_types=1);

namespace App\Repository;

class MenuRepository extends BaseRepository
{
    public function estatisticasPorPosto(int $ano): array
    {
        $res = ['ano_selecionado' => $ano];

        $res['clientes']       = $this->conta("SELECT COUNT(*) FROM tbl_cliente WHERE posto = $1 AND EXTRACT(YEAR FROM data_input) = $2", [$this->posto, $ano]);
        $res['produtos']       = $this->conta("SELECT COUNT(*) FROM tbl_produto WHERE posto = $1 AND EXTRACT(YEAR FROM data_input) = $2", [$this->posto, $ano]);
        $res['pecas']          = $this->conta("SELECT COUNT(*) FROM tbl_peca WHERE posto = $1 AND EXTRACT(YEAR FROM data_input) = $2", [$this->posto, $ano]);
        $res['ordens_servico'] = $this->conta("SELECT COUNT(*) FROM tbl_os WHERE posto = $1 AND EXTRACT(YEAR FROM data_abertura) = $2", [$this->posto, $ano]);
        $res['usuarios']       = $this->conta("SELECT COUNT(*) FROM tbl_usuario WHERE posto = $1", [$this->posto]);

        $sqlStatusOS = "
            SELECT
                COUNT(*) FILTER (WHERE st.codigo IN ('finalizada_com_conserto', 'finalizada_sem_conserto')) AS finalizadas,
                COUNT(*) FILTER (WHERE COALESCE(st.codigo, 'aguardando_analise') NOT IN ('finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada')) AS abertas,
                COUNT(*) FILTER (WHERE st.codigo = 'cancelada') AS canceladas
            FROM tbl_os o
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.posto = $1
              AND EXTRACT(YEAR FROM o.data_abertura) = $2
        ";
        $rowOS                 = $this->fetchOne($sqlStatusOS, [$this->posto, $ano]) ?? [];
        $res['os_finalizadas'] = (int) ($rowOS['finalizadas'] ?? 0);
        $res['os_abertas']     = (int) ($rowOS['abertas']     ?? 0);
        $res['os_canceladas']  = (int) ($rowOS['canceladas']  ?? 0);

        $res['produto_ativo']   = $this->conta("SELECT COUNT(*) FROM tbl_produto WHERE ativo = true  AND posto = $1 AND EXTRACT(YEAR FROM data_input) = $2", [$this->posto, $ano]);
        $res['produto_inativo'] = $this->conta("SELECT COUNT(*) FROM tbl_produto WHERE ativo = false AND posto = $1 AND EXTRACT(YEAR FROM data_input) = $2", [$this->posto, $ano]);
        $res['peca_ativa']      = $this->conta("SELECT COUNT(*) FROM tbl_peca WHERE ativo = true  AND posto = $1 AND EXTRACT(YEAR FROM data_input) = $2", [$this->posto, $ano]);
        $res['peca_inativa']    = $this->conta("SELECT COUNT(*) FROM tbl_peca WHERE ativo = false AND posto = $1 AND EXTRACT(YEAR FROM data_input) = $2", [$this->posto, $ano]);

        $sqlTecnico = "
            SELECT u.nome, COUNT(o.os) AS total
            FROM tbl_os o
            JOIN tbl_usuario u ON u.usuario = o.tecnico
            WHERE o.posto = $1
              AND EXTRACT(YEAR FROM o.data_abertura) = $2
            GROUP BY u.nome
            ORDER BY total DESC
            LIMIT 8
        ";
        $tecnicos = $this->fetchAll($sqlTecnico, [$this->posto, $ano]);
        $res['os_por_tecnico'] = array_map(fn($row) => [
            'nome'  => $row['nome'],
            'total' => (int) $row['total'],
        ], $tecnicos);

        $sqlEstoque = "
            SELECT
                TO_CHAR(DATE_TRUNC('month', data_input), 'Mon/YY') AS mes,
                DATE_TRUNC('month', data_input) AS mes_ordem,
                SUM(CASE WHEN tipo = 'E' THEN qtde ELSE 0 END) AS entradas,
                SUM(CASE WHEN tipo = 'S' THEN qtde ELSE 0 END) AS saidas
            FROM tbl_estoque_movimento
            WHERE posto = $1
              AND EXTRACT(YEAR FROM data_input) = $2
            GROUP BY mes_ordem, mes
            ORDER BY mes_ordem ASC
        ";
        $estoques = $this->fetchAll($sqlEstoque, [$this->posto, $ano]);
        $res['estoque_mensal'] = array_map(fn($row) => [
            'mes'      => $row['mes'],
            'entradas' => (int) $row['entradas'],
            'saidas'   => (int) $row['saidas'],
        ], $estoques);

        $sqlPecas = "
            SELECT p.descricao, SUM(oi.quantidade) AS total
            FROM tbl_os_item oi
            JOIN tbl_peca p ON p.peca = oi.peca
            JOIN tbl_os o ON o.os = oi.os
            WHERE o.posto = $1
              AND EXTRACT(YEAR FROM o.data_abertura) = $2
            GROUP BY p.descricao
            ORDER BY total DESC
            LIMIT 8
        ";
        $pecas = $this->fetchAll($sqlPecas, [$this->posto, $ano]);
        $res['pecas_mais_usadas'] = array_map(fn($row) => [
            'descricao' => $row['descricao'],
            'total'     => (int) $row['total'],
        ], $pecas);

        $sqlTimeline = "
            SELECT
                EXTRACT(MONTH FROM data_abertura)::int AS mes_num,
                COUNT(*) AS total
            FROM tbl_os
            WHERE posto = $1
              AND EXTRACT(YEAR FROM data_abertura) = $2
            GROUP BY mes_num
            ORDER BY mes_num ASC
        ";
        $timelineRows = $this->fetchAll($sqlTimeline, [$this->posto, $ano]);
        $totaisPorMes = [];
        foreach ($timelineRows as $row) {
            $totaisPorMes[(int) $row['mes_num']] = (int) $row['total'];
        }

        $nomesMeses = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        $res['os_timeline'] = [];
        foreach ($nomesMeses as $mesNum => $nomeMes) {
            $res['os_timeline'][] = [
                'mes_num' => $mesNum,
                'mes'     => $nomeMes,
                'dia'     => $nomeMes,
                'total'   => $totaisPorMes[$mesNum] ?? 0,
            ];
        }

        return $res;
    }

    public function modalOs(int $ano, ?int $mes = null): array
    {
        $params  = [$this->posto, $ano];
        $condMes = '';

        if ($mes !== null && $mes > 0) {
            $params[] = $mes;
            $condMes  = ' AND EXTRACT(MONTH FROM o.data_abertura) = $3';
        }

        $sql = "
            SELECT o.os,
                   to_char(o.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                   o.nome_consumidor,
                   o.cpf_consumidor,
                   p.descricao AS produto,
                   u.nome AS tecnico,
                   COALESCE(st.descricao, 'Em Aberto') AS status
            FROM tbl_os o
            LEFT JOIN tbl_produto p ON p.produto = o.produto
            LEFT JOIN tbl_usuario u ON u.usuario = o.tecnico
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.posto = $1
              AND EXTRACT(YEAR FROM o.data_abertura) = $2
              {$condMes}
            ORDER BY o.os ASC
        ";

        return $this->fetchAll($sql, $params);
    }

    public function modalOsAbertas(int $ano): array
    {
        $sql = "
            SELECT o.os,
                   to_char(o.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                   o.nome_consumidor,
                   o.cpf_consumidor,
                   p.descricao AS produto,
                   u.nome AS tecnico
            FROM tbl_os o
            LEFT JOIN tbl_produto p ON p.produto = o.produto
            LEFT JOIN tbl_usuario u ON u.usuario = o.tecnico
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.posto = $1
              AND COALESCE(st.codigo, 'aguardando_analise') NOT IN ('finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada')
              AND EXTRACT(YEAR FROM o.data_abertura) = $2
            ORDER BY o.os ASC
        ";

        return $this->fetchAll($sql, [$this->posto, $ano]);
    }

    public function modalClientes(int $ano): array
    {
        $sql = "
            SELECT nome, cpf, cidade, estado, bairro, endereco, numero
            FROM tbl_cliente
            WHERE posto = $1
              AND EXTRACT(YEAR FROM data_input) = $2
            ORDER BY nome ASC
        ";

        return $this->fetchAll($sql, [$this->posto, $ano]);
    }

    public function modalProdutos(int $ano): array
    {
        $sql = "
            SELECT codigo, descricao,
                   CASE WHEN ativo THEN 'Ativo' ELSE 'Inativo' END AS situacao
            FROM tbl_produto
            WHERE posto = $1
              AND EXTRACT(YEAR FROM data_input) = $2
            ORDER BY descricao ASC
        ";

        return $this->fetchAll($sql, [$this->posto, $ano]);
    }

    public function modalPecas(int $ano): array
    {
        $sql = "
            SELECT codigo, descricao,
                   CASE WHEN ativo THEN 'Ativa' ELSE 'Inativa' END AS situacao
            FROM tbl_peca
            WHERE posto = $1
              AND EXTRACT(YEAR FROM data_input) = $2
            ORDER BY descricao ASC
        ";

        return $this->fetchAll($sql, [$this->posto, $ano]);
    }

    public function modalUsuarios(): array
    {
        $sql = "
            SELECT nome, login,
                   CASE WHEN tecnico THEN 'Sim' ELSE 'Não' END AS tecnico,
                   CASE WHEN master  THEN 'Sim' ELSE 'Não' END AS master,
                   CASE WHEN ativo   THEN 'Ativo' ELSE 'Inativo' END AS situacao
            FROM tbl_usuario
            WHERE posto = $1
            ORDER BY nome ASC
        ";

        return $this->fetchAll($sql, [$this->posto]);
    }

    public function modalOsPorStatus(int $ano, ?string $filtro): array
    {
        $condicao = match ($filtro) {
            'Finalizadas' => "st.codigo IN ('finalizada_com_conserto', 'finalizada_sem_conserto')",
            'Canceladas'  => "st.codigo = 'cancelada'",
            default       => "COALESCE(st.codigo, 'aguardando_analise') NOT IN ('finalizada_com_conserto', 'finalizada_sem_conserto', 'cancelada')",
        };

        $sql = "
            SELECT o.os,
                   to_char(o.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                   o.nome_consumidor,
                   o.cpf_consumidor,
                   p.descricao AS produto,
                   u.nome AS tecnico
            FROM tbl_os o
            LEFT JOIN tbl_produto p ON p.produto = o.produto
            LEFT JOIN tbl_usuario u ON u.usuario = o.tecnico
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.posto = $1
              AND {$condicao}
              AND EXTRACT(YEAR FROM o.data_abertura) = $2
            ORDER BY o.data_abertura DESC
        ";

        return $this->fetchAll($sql, [$this->posto, $ano]);
    }

    public function modalOsPorTecnico(int $ano, string $tecnicoNome): array
    {
        $sql = "
            SELECT o.os,
                   to_char(o.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                   o.nome_consumidor,
                   o.cpf_consumidor,
                   p.descricao AS produto,
                   COALESCE(st.descricao, 'Em Aberto') AS status
            FROM tbl_os o
            LEFT JOIN tbl_produto p ON p.produto = o.produto
            LEFT JOIN tbl_usuario u ON u.usuario = o.tecnico
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.posto = $1
              AND u.nome = $2
              AND EXTRACT(YEAR FROM o.data_abertura) = $3
            ORDER BY o.data_abertura DESC
        ";

        return $this->fetchAll($sql, [$this->posto, $tecnicoNome, $ano]);
    }

    public function modalPecasUsadas(int $ano, string $pecaDescricao): array
    {
        $sql = "
            SELECT o.os,
                   to_char(o.data_abertura, 'DD/MM/YYYY') AS data_abertura,
                   o.nome_consumidor,
                   oi.quantidade,
                   u.nome AS tecnico,
                   COALESCE(st.descricao, 'Em Aberto') AS status
            FROM tbl_os_item oi
            JOIN tbl_os o ON o.os = oi.os
            JOIN tbl_peca p ON p.peca = oi.peca
            LEFT JOIN tbl_usuario u ON u.usuario = o.tecnico
            LEFT JOIN tbl_status_os st ON st.status_os = o.status_os
            WHERE o.posto = $1
              AND p.descricao = $2
              AND EXTRACT(YEAR FROM o.data_abertura) = $3
            ORDER BY o.data_abertura DESC
        ";

        return $this->fetchAll($sql, [$this->posto, $pecaDescricao, $ano]);
    }

    private function conta(string $sql, array $params): int
    {
        $val = $this->fetchValue($sql, $params, 0);
        return $val !== null ? (int) $val : 0;
    }
}
