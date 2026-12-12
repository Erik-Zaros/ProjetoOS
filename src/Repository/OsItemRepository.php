<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LogAuditor;

class OsItemRepository extends BaseRepository
{
    public function buscarPorId(int $osItem, int $os): ?array
    {
        $sql = "
            SELECT os_item, os, peca, quantidade, servico_realizado, usou_estoque
            FROM tbl_os_item
            WHERE os_item = $1 AND os = $2 AND posto = $3
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$osItem, $os, $this->posto]);
    }

    public function buscarPorOsEPeca(int $os, int $peca): ?array
    {
        $sql = "
            SELECT os_item, os, peca, quantidade, servico_realizado, usou_estoque
            FROM tbl_os_item
            WHERE os = $1 AND peca = $2 AND posto = $3
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$os, $peca, $this->posto]);
    }

    public function inserir(int $os, int $peca, int $quantidade, int $servicoRealizado): ?int
    {
        $sql = "
            INSERT INTO tbl_os_item (os, peca, quantidade, servico_realizado, posto, usou_estoque)
            VALUES ($1, $2, $3, $4, $5, FALSE)
            RETURNING os_item
        ";

        $id = $this->fetchValue($sql, [$os, $peca, $quantidade, $servicoRealizado, $this->posto], 'os_item');
        if ($id === null) {
            return null;
        }

        $id = (int) $id;

        LogAuditor::registrar(
            'tbl_os_item',
            (string) $os,
            'insert',
            null,
            [
                'os_item'           => $id,
                'peca'              => $peca,
                'quantidade'        => $quantidade,
                'servico_realizado' => $servicoRealizado,
                'usou_estoque'      => false,
            ],
            $this->usuario,
            $this->posto
        );

        return $id;
    }

    public function atualizarPorOsEPeca(int $os, int $peca, int $quantidade, int $servicoRealizado): bool
    {
        $antes = $this->buscarPorOsEPeca($os, $peca);

        $sql = "
            UPDATE tbl_os_item
               SET quantidade = $1,
                   servico_realizado = $2
             WHERE os = $3 AND peca = $4 AND posto = $5
        ";

        $res = $this->execute($sql, [$quantidade, $servicoRealizado, $os, $peca, $this->posto]);
        $ok  = $res !== false;

        if ($ok && $antes) {
            LogAuditor::registrar(
                'tbl_os_item',
                (string) $os,
                'update',
                [
                    'os_item'           => $antes['os_item'],
                    'peca'              => $antes['peca'],
                    'quantidade'        => $antes['quantidade'],
                    'servico_realizado' => $antes['servico_realizado'],
                    'usou_estoque'      => $antes['usou_estoque'],
                ],
                [
                    'os_item'           => $antes['os_item'],
                    'peca'              => $peca,
                    'quantidade'        => $quantidade,
                    'servico_realizado' => $servicoRealizado,
                    'usou_estoque'      => $antes['usou_estoque'],
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function marcarUsouEstoque(int $osItem, int $os): bool
    {
        $antes = $this->buscarPorId($osItem, $os);
        $sql   = "
            UPDATE tbl_os_item
               SET usou_estoque = TRUE
             WHERE os_item = $1 AND os = $2 AND posto = $3
        ";

        $res = $this->execute($sql, [$osItem, $os, $this->posto]);
        $ok  = $res !== false && pg_affected_rows($res) > 0;

        if ($ok && $antes) {
            LogAuditor::registrar(
                'tbl_os_item',
                (string) $os,
                'update',
                [
                    'os_item'      => $antes['os_item'],
                    'peca'         => $antes['peca'],
                    'quantidade'   => $antes['quantidade'],
                    'usou_estoque' => false,
                ],
                [
                    'os_item'      => $antes['os_item'],
                    'peca'         => $antes['peca'],
                    'quantidade'   => $antes['quantidade'],
                    'usou_estoque' => true,
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $ok;
    }

    public function remover(int $osItem, int $os): bool
    {
        $antes = $this->buscarPorId($osItem, $os);
        if (!$antes) {
            return false;
        }

        $sql = "DELETE FROM tbl_os_item WHERE os_item = $1 AND os = $2 AND posto = $3";
        $res = $this->execute($sql, [$osItem, $os, $this->posto]);
        $ok  = $res !== false && pg_affected_rows($res) > 0;

        if ($ok) {
            LogAuditor::registrar(
                'tbl_os_item',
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

    public function listarPorOs(int $os): array
    {
        $sql = "
            SELECT i.os_item, i.os, i.peca, i.quantidade, i.servico_realizado, i.usou_estoque,
                   to_char(i.data_input, 'DD/MM/YYYY HH24:MI') AS data_input,
                   p.codigo, p.descricao,
                   s.descricao AS descricao_servico_realizado,
                   COALESCE(s.usa_estoque, FALSE) AS usa_estoque
            FROM tbl_os_item i
            INNER JOIN tbl_peca p ON i.peca = p.peca
            LEFT JOIN tbl_servico_realizado s ON s.servico_realizado = i.servico_realizado
            WHERE i.os = $1 AND i.posto = $2
            ORDER BY p.descricao ASC
        ";

        return $this->fetchAll($sql, [$os, $this->posto]);
    }

    public function listarListaBasica(int $produto): array
    {
        $sql = "
            SELECT lb.peca, p.codigo, p.descricao
            FROM tbl_lista_basica lb
            INNER JOIN tbl_peca p ON lb.peca = p.peca
            WHERE lb.produto = $1 AND lb.posto = $2
            ORDER BY p.descricao ASC
        ";

        return $this->fetchAll($sql, [$produto, $this->posto]);
    }

    public function buscarPecas(string $termo, int $produto): array
    {
        $termo = trim($termo);
        if ($produto <= 0 || strlen($termo) < 2) {
            return [];
        }

        $sql = "
            SELECT p.peca, p.codigo, p.descricao
            FROM tbl_lista_basica lb
            INNER JOIN tbl_peca p ON lb.peca = p.peca
            WHERE lb.produto = $1
              AND lb.posto = $2
              AND (p.codigo ILIKE $3 OR p.descricao ILIKE $3)
              AND p.ativo IS TRUE
            ORDER BY p.descricao ASC
            LIMIT 20
        ";

        $rows  = $this->fetchAll($sql, [$produto, $this->posto, '%' . $termo . '%']);
        $pecas = [];

        foreach ($rows as $row) {
            $pecas[] = [
                'id'        => $row['peca'],
                'peca'      => $row['peca'],
                'codigo'    => $row['codigo'],
                'descricao' => $row['descricao'],
                'label'     => "{$row['codigo']} - {$row['descricao']}",
                'value'     => "{$row['codigo']} - {$row['descricao']}",
            ];
        }

        return $pecas;
    }

    public function buscarLupaPecasProduto(int $produto, string $tipo = 'descricao', string $termo = ''): array
    {
        if ($produto <= 0) {
            return [];
        }

        $coluna = $tipo === 'codigo' ? 'p.codigo' : 'p.descricao';
        $params = [$produto, $this->posto];
        $filtro = '';

        $termo = trim($termo);
        if ($termo !== '') {
            $params[] = '%' . $termo . '%';
            $filtro   = " AND {$coluna} ILIKE $3";
        }

        $sql = "
            SELECT p.peca, p.codigo, p.descricao, p.ativo
            FROM tbl_lista_basica lb
            INNER JOIN tbl_peca p ON lb.peca = p.peca
            WHERE lb.produto = $1
              AND lb.posto = $2
              AND p.ativo IS TRUE
              {$filtro}
            ORDER BY p.descricao ASC
            LIMIT 100
        ";

        return $this->fetchAll($sql, $params);
    }
}
