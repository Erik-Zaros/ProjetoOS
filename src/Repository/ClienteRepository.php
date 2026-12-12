<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Cliente;
use App\Model\LogAuditor;
use App\Sanitizer\Sanitizer;

class ClienteRepository extends BaseRepository
{
    public function inserir(Cliente $cliente): ?int
    {
        $sql = "
            INSERT INTO tbl_cliente (cpf, nome, cep, endereco, bairro, numero, cidade, estado, posto)
            VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9)
            RETURNING cliente
        ";

        $params = [
            $cliente->getCpf(),
            $cliente->getNome(),
            $cliente->getCep(),
            $cliente->getEndereco(),
            $cliente->getBairro(),
            $cliente->getNumero(),
            $cliente->getCidade(),
            $cliente->getEstado(),
            $this->posto,
        ];

        $novoId = $this->fetchValue($sql, $params, 'cliente');
        if ($novoId === null) {
            return null;
        }

        $novoId = (int) $novoId;

        LogAuditor::registrar(
            'tbl_cliente',
            (string) $novoId,
            'insert',
            null,
            [
                'cpf'      => $cliente->getCpf(),
                'nome'     => $cliente->getNome(),
                'cep'      => $cliente->getCep(),
                'endereco' => $cliente->getEndereco(),
                'bairro'   => $cliente->getBairro(),
                'numero'   => $cliente->getNumero(),
                'cidade'   => $cliente->getCidade(),
                'estado'   => $cliente->getEstado(),
            ],
            $this->usuario,
            $this->posto
        );

        return $novoId;
    }

    public function atualizar(Cliente $cliente): bool
    {
        $id = $cliente->getId();

        $sqlAntes = "
            SELECT cpf, nome, cep, endereco, bairro, numero, cidade, estado
            FROM tbl_cliente
            WHERE cliente = $1 AND posto = $2
        ";
        $antes = $this->fetchOne($sqlAntes, [$id, $this->posto]);

        $sql = "
            UPDATE tbl_cliente
               SET nome = $1,
                   cep = $2,
                   endereco = $3,
                   bairro = $4,
                   numero = $5,
                   cidade = $6,
                   estado = $7
             WHERE cliente = $8 AND posto = $9
        ";

        $res = $this->execute($sql, [
            $cliente->getNome(),
            $cliente->getCep(),
            $cliente->getEndereco(),
            $cliente->getBairro(),
            $cliente->getNumero(),
            $cliente->getCidade(),
            $cliente->getEstado(),
            $id,
            $this->posto,
        ]);

        if ($res) {
            LogAuditor::registrar(
                'tbl_cliente',
                (string) $id,
                'update',
                $antes,
                [
                    'cpf'      => $cliente->getCpf(),
                    'nome'     => $cliente->getNome(),
                    'cep'      => $cliente->getCep(),
                    'endereco' => $cliente->getEndereco(),
                    'bairro'   => $cliente->getBairro(),
                    'numero'   => $cliente->getNumero(),
                    'cidade'   => $cliente->getCidade(),
                    'estado'   => $cliente->getEstado(),
                ],
                $this->usuario,
                $this->posto
            );
        }

        return $res !== false;
    }

    public function atualizarNomeCpf(int $clienteId, string $nome, string $cpf): bool
    {
        $sql = "UPDATE tbl_cliente SET nome = $1, cpf = $2 WHERE cliente = $3 AND posto = $4";
        $res = $this->execute($sql, [$nome, $cpf, $clienteId, $this->posto]);
        return $res !== false;
    }

    public function buscarPorCpfOuNome(string $cpf, string $nome): ?array
    {
        $sql = "
            SELECT cliente, nome, cpf
            FROM tbl_cliente
            WHERE (cpf = $1 OR nome = $2) AND posto = $3
            LIMIT 1
        ";

        return $this->fetchOne($sql, [$cpf, $nome, $this->posto]);
    }

    public function buscarPorCpf(string $cpf): ?Cliente
    {
        $cpf = Sanitizer::onlyDigits($cpf);

        $sql = "
            SELECT cliente, cpf, nome, cep, endereco, bairro, numero, cidade, estado
            FROM tbl_cliente
            WHERE trim(cpf) = trim($1) AND posto = $2
        ";

        $row = $this->fetchOne($sql, [$cpf, $this->posto]);
        return $row ? $this->tratar($row) : null;
    }

    public function buscarPorId(int $id): ?Cliente
    {
        $sql = "
            SELECT cliente, cpf, nome, cep, endereco, bairro, numero, cidade, estado
            FROM tbl_cliente
            WHERE cliente = $1 AND posto = $2
        ";

        $row = $this->fetchOne($sql, [$id, $this->posto]);
        return $row ? $this->tratar($row) : null;
    }

    public function listarTodos(): array
    {
        $sql = "
            SELECT cliente, cpf, nome, cep, endereco, bairro, numero, cidade, estado
            FROM tbl_cliente
            WHERE posto = $1
            ORDER BY cpf ASC
            LIMIT 500
        ";

        $rows     = $this->fetchAll($sql, [$this->posto]);
        $clientes = [];

        foreach ($rows as $row) {
            $clientes[] = $this->tratar($row)->toArray();
        }

        return $clientes;
    }

    public function autocompleteClientes(string $termo): array
    {
        $sql = "
            SELECT nome, cpf, cep, endereco, bairro, numero, cidade, estado
            FROM tbl_cliente
            WHERE cep IS NOT NULL
              AND nome ILIKE $1
              AND posto = $2
            ORDER BY nome
            LIMIT 20
        ";

        $rows      = $this->fetchAll($sql, ['%' . trim($termo) . '%', $this->posto]);
        $sugestoes = [];

        foreach ($rows as $row) {
            $sugestoes[] = [
                'label'    => $row['nome'] . ' (' . $row['cpf'] . ')',
                'value'    => $row['nome'],
                'cpf'      => $row['cpf'],
                'cep'      => $row['cep'],
                'endereco' => $row['endereco'],
                'bairro'   => $row['bairro'],
                'numero'   => $row['numero'],
                'cidade'   => $row['cidade'],
                'estado'   => $row['estado'],
            ];
        }

        return $sugestoes;
    }

    public function relatorio(array $filtros, bool $limit): array
    {
        $dataInicio = Sanitizer::date($filtros['dataInicio'] ?? '') ?? '';
        $dataFim    = Sanitizer::date($filtros['dataFim'] ?? '') ?? '';
        $cpf        = trim((string) ($filtros['cpf'] ?? ''));
        $nome       = trim((string) ($filtros['nome'] ?? ''));
        $clienteOs  = ($filtros['cliente_os'] ?? '') === 'on' || ($filtros['cliente_os'] ?? '') === '1' || ($filtros['cliente_os'] ?? '') === 'true';

        $params = [$this->posto, $dataInicio, $dataFim];
        $cond   = ' AND tbl_cliente.data_input::date BETWEEN $2 AND $3 ';

        if ($cpf !== '') {
            $params[] = '%' . $cpf . '%';
            $cond    .= ' AND tbl_cliente.cpf ILIKE $' . count($params);
        }

        if ($nome !== '') {
            $params[] = '%' . $nome . '%';
            $cond    .= ' AND tbl_cliente.nome ILIKE $' . count($params);
        }

        $condPri   = $clienteOs ? ' AND os_cliente.oss IS NOT NULL ' : '';
        $condLimit = $limit ? ' LIMIT 500 ' : '';

        $sql = "
            WITH clientes_filtrados AS (
                SELECT tbl_cliente.cliente,
                       tbl_cliente.nome,
                       tbl_cliente.cpf,
                       tbl_cliente.cep,
                       tbl_cliente.endereco,
                       tbl_cliente.bairro,
                       tbl_cliente.numero,
                       tbl_cliente.cidade,
                       tbl_cliente.estado,
                       to_char(tbl_cliente.data_input, 'DD/MM/YYYY') AS data_cadastro
                FROM tbl_cliente
                WHERE tbl_cliente.posto = $1
                {$cond}
            ),
            os_cliente AS (
                SELECT tbl_os.cliente,
                       string_agg(tbl_os.os::text, ', ' ORDER BY tbl_os.os) AS oss
                FROM tbl_os
                WHERE tbl_os.posto = $1
                GROUP BY tbl_os.cliente
            )
            SELECT clientes_filtrados.*, os_cliente.oss
            FROM clientes_filtrados
            LEFT JOIN os_cliente ON os_cliente.cliente = clientes_filtrados.cliente
            WHERE 1 = 1
            {$condPri}
            ORDER BY clientes_filtrados.nome
            {$condLimit}
        ";

        return $this->fetchAll($sql, $params);
    }

    private function tratar(array $row): Cliente
    {
        return new Cliente([
            'cliente'  => $row['cliente']  ?? null,
            'cpf'      => $row['cpf']      ?? '',
            'nome'     => $row['nome']     ?? '',
            'cep'      => $row['cep']      ?? '',
            'endereco' => $row['endereco'] ?? '',
            'bairro'   => $row['bairro']   ?? '',
            'numero'   => $row['numero']   ?? '',
            'cidade'   => $row['cidade']   ?? '',
            'estado'   => $row['estado']   ?? '',
        ], $this->posto);
    }
}
