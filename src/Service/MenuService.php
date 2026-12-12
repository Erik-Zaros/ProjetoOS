<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Repository\MenuRepository;
use App\Response\Response;

class MenuService
{
    private MenuRepository $repository;
    private int $posto;

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->repository = new MenuRepository($this->posto);
    }

    public function estatisticas(?int $ano = null): array
    {
        $anoValido = ($ano !== null && $ano > 0) ? $ano : (int) date('Y');
        return Response::ok($this->repository->estatisticasPorPosto($anoValido));
    }

    public function estatisticasDados(int $posto, ?int $ano = null): array
    {
        $repo      = new MenuRepository($posto);
        $anoValido = ($ano !== null && $ano > 0) ? $ano : (int) date('Y');
        return $repo->estatisticasPorPosto($anoValido);
    }

    public function modalDashboard(string $tipo, ?string $filtro = null, ?int $ano = null): array
    {
        $anoValido = ($ano !== null && $ano > 0) ? $ano : (int) date('Y');

        switch ($tipo) {
            case 'os':
                $mes  = ($filtro !== null && $filtro !== '' && is_numeric($filtro)) ? (int) $filtro : null;
                $rows = $this->mascararCpfRows($this->repository->modalOs($anoValido, $mes), 'cpf_consumidor');

                return Response::ok([
                    'titulo'  => 'Ordens de Serviço (' . $anoValido . ')',
                    'colunas' => ['OS', 'Data Abertura', 'Consumidor', 'CPF', 'Produto', 'Técnico', 'Status'],
                    'campos'  => ['os', 'data_abertura', 'nome_consumidor', 'cpf_consumidor', 'produto', 'tecnico', 'status'],
                    'dados'   => $rows,
                ]);

            case 'os_abertas':
                $rows = $this->mascararCpfRows($this->repository->modalOsAbertas($anoValido), 'cpf_consumidor');

                return Response::ok([
                    'titulo'  => 'OS Abertas (' . $anoValido . ')',
                    'colunas' => ['OS', 'Data Abertura', 'Consumidor', 'CPF', 'Produto', 'Técnico'],
                    'campos'  => ['os', 'data_abertura', 'nome_consumidor', 'cpf_consumidor', 'produto', 'tecnico'],
                    'dados'   => $rows,
                ]);

            case 'clientes':
                $rows = $this->mascararCpfRows($this->repository->modalClientes($anoValido), 'cpf');

                return Response::ok([
                    'titulo'  => 'Clientes Cadastrados (' . $anoValido . ')',
                    'colunas' => ['Nome', 'CPF', 'Cidade', 'Estado', 'Bairro', 'Endereço', 'Número'],
                    'campos'  => ['nome', 'cpf', 'cidade', 'estado', 'bairro', 'endereco', 'numero'],
                    'dados'   => $rows,
                ]);

            case 'produtos':
                return Response::ok([
                    'titulo'  => 'Produtos Cadastrados (' . $anoValido . ')',
                    'colunas' => ['Código', 'Descrição', 'Situação'],
                    'campos'  => ['codigo', 'descricao', 'situacao'],
                    'dados'   => $this->repository->modalProdutos($anoValido),
                ]);

            case 'pecas':
                return Response::ok([
                    'titulo'  => 'Peças Cadastradas (' . $anoValido . ')',
                    'colunas' => ['Código', 'Descrição', 'Situação'],
                    'campos'  => ['codigo', 'descricao', 'situacao'],
                    'dados'   => $this->repository->modalPecas($anoValido),
                ]);

            case 'usuarios':
                return Response::ok([
                    'titulo'  => 'Usuários do Sistema',
                    'colunas' => ['Nome', 'Login', 'Técnico', 'Master', 'Situação'],
                    'campos'  => ['nome', 'login', 'tecnico', 'master', 'situacao'],
                    'dados'   => $this->repository->modalUsuarios(),
                ]);

            case 'os_status':
                $rows = $this->mascararCpfRows($this->repository->modalOsPorStatus($anoValido, $filtro), 'cpf_consumidor');

                return Response::ok([
                    'titulo'  => 'OS — ' . ($filtro ?? 'Abertas') . ' (' . $anoValido . ')',
                    'colunas' => ['OS', 'Data Abertura', 'Consumidor', 'CPF', 'Produto', 'Técnico'],
                    'campos'  => ['os', 'data_abertura', 'nome_consumidor', 'cpf_consumidor', 'produto', 'tecnico'],
                    'dados'   => $rows,
                ]);

            case 'os_tecnico':
                $tecnicoNome = (string) ($filtro ?? '');
                $rows        = $this->mascararCpfRows($this->repository->modalOsPorTecnico($anoValido, $tecnicoNome), 'cpf_consumidor');

                return Response::ok([
                    'titulo'  => 'OS — Técnico: ' . $tecnicoNome . ' (' . $anoValido . ')',
                    'colunas' => ['OS', 'Data Abertura', 'Consumidor', 'CPF', 'Produto', 'Status'],
                    'campos'  => ['os', 'data_abertura', 'nome_consumidor', 'cpf_consumidor', 'produto', 'status'],
                    'dados'   => $rows,
                ]);

            case 'pecas_usadas':
                $pecaDesc = (string) ($filtro ?? '');

                return Response::ok([
                    'titulo'  => 'OS com peça: ' . $pecaDesc . ' (' . $anoValido . ')',
                    'colunas' => ['OS', 'Data Abertura', 'Consumidor', 'Qtde', 'Técnico', 'Status'],
                    'campos'  => ['os', 'data_abertura', 'nome_consumidor', 'quantidade', 'tecnico', 'status'],
                    'dados'   => $this->repository->modalPecasUsadas($anoValido, $pecaDesc),
                ]);

            default:
                return Response::error('Tipo de consulta inválido.', 400);
        }
    }

    private function mascararCpfRows(array $rows, string $campo): array
    {
        foreach ($rows as &$r) {
            if (!empty($r[$campo])) {
                $r[$campo] = FuncoesService::mascaraCpfCnpj((string) $r[$campo]);
            }
        }
        return $rows;
    }
}
