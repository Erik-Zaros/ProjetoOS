<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Model\Cliente;
use App\Model\Estoque;
use App\Model\Os;
use App\Repository\ClienteRepository;
use App\Repository\DefeitoConstatadoRepository;
use App\Repository\DiagnosticoRepository;
use App\Repository\EstoqueRepository;
use App\Repository\ListaBasicaRepository;
use App\Repository\OrcamentoOsRepository;
use App\Repository\OsItemRepository;
use App\Repository\OsRepository;
use App\Repository\PecaRepository;
use App\Repository\ServicoRealizadoRepository;
use App\Response\Response;
use App\Sanitizer\Sanitizer;
use App\Validator\OsValidator;

class OsService
{
    private const STATUS_FINALIZADOS = ['finalizada_com_conserto', 'finalizada_sem_conserto'];

    private OsRepository $repository;
    private OsItemRepository $itemRepository;
    private ClienteRepository $clienteRepository;
    private ListaBasicaRepository $listaBasicaRepository;
    private PecaRepository $pecaRepository;
    private ServicoRealizadoRepository $servicoRepository;
    private EstoqueRepository $estoqueRepository;
    private DiagnosticoRepository $diagnosticoRepository;
    private DefeitoConstatadoRepository $defeitoRepository;
    private OrcamentoOsRepository $orcamentoRepository;
    private int $posto;
    private int $usuario;

    public function __construct()
    {
        $this->posto                 = (int) Autenticador::getPosto();
        $this->usuario               = (int) Autenticador::getUsuario();
        $this->repository            = new OsRepository($this->posto, $this->usuario);
        $this->itemRepository        = new OsItemRepository($this->posto, $this->usuario);
        $this->clienteRepository     = new ClienteRepository($this->posto, $this->usuario);
        $this->listaBasicaRepository = new ListaBasicaRepository($this->posto, $this->usuario);
        $this->pecaRepository        = new PecaRepository($this->posto, $this->usuario);
        $this->servicoRepository     = new ServicoRealizadoRepository($this->posto, $this->usuario);
        $this->estoqueRepository     = new EstoqueRepository($this->posto, $this->usuario);
        $this->diagnosticoRepository = new DiagnosticoRepository($this->posto, $this->usuario);
        $this->defeitoRepository     = new DefeitoConstatadoRepository($this->posto, $this->usuario);
        $this->orcamentoRepository   = new OrcamentoOsRepository($this->posto, $this->usuario);
    }

    public function cadastrar(array $dados): array
    {
        $dados['data_conserto'] = $existente['data_conserto'] ?? null;

        if ($this->ehTecnico()) {
            return Response::forbidden('Técnicos não podem cadastrar novas Ordens de Serviço.');
        }

        $erros = OsValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $os = new Os($dados, $this->posto);

        $erroPecas = $this->validarPecasListaBasica($os->getProduto(), $os->getPecas());
        if ($erroPecas !== null) {
            return Response::error($erroPecas, 422, ['pecas' => $erroPecas]);
        }

        $this->repository->begin();

        try {
            $clienteId = $this->sincronizarCliente($os);
            $osId      = $this->repository->inserir($os, $clienteId);

            $this->persistirPecas($osId, $os->getPecas(), false);
            $this->persistirDiagnosticos($osId, $os->getDiagnosticos());
            $this->repository->atualizarStatusBanco($osId);

            $this->repository->commit();

            return Response::created(['os' => $osId], 'OS cadastrada com sucesso!');
        } catch (\Throwable $e) {
            $this->repository->rollback();
            return Response::error($e->getMessage(), 400);
        }
    }

    public function atualizar(array $dados): array
    {
        $osIdPre = (int) ($dados['os'] ?? 0);
        if ($osIdPre <= 0) {
            return Response::validationError(['os' => 'ID da OS é obrigatório para edição.'], 'ID da OS é obrigatório para edição.');
        }

        $existente = $this->repository->buscarPorId($osIdPre);
        if (!$existente) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $existente['status_codigo'] ?? 'aguardando_analise';
        if (!empty($existente['data_conserto'])) {
            return Response::alert('Esta OS já foi marcada como consertada.');
        }
        if (in_array($statusCodigo, self::STATUS_FINALIZADOS, true)) {
            return Response::error('OS já finalizada. Não é possível editar.', 422);
        }
        if ($statusCodigo === 'cancelada') {
            return Response::error('OS já cancelada. Não é possível editar.', 422);
        }

        $dados['data_conserto'] = $existente['data_conserto'] ?? null;

        if ($this->ehTecnico()) {
            $camposPreservados = [
                'data_abertura', 'nota_fiscal', 'tipo_atendimento', 'tecnico',
                'nome_consumidor', 'cpf_consumidor', 'cep_consumidor',
                'endereco_consumidor', 'numero_consumidor', 'bairro_consumidor',
                'cidade_consumidor', 'estado_consumidor',
            ];
            foreach ($camposPreservados as $campo) {
                $dados[$campo] = $existente[$campo] ?? '';
            }
        }

        $erros = OsValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $os        = new Os($dados, $this->posto);
        $osId      = (int) $os->getId();
        $erroPecas = $this->validarPecasListaBasica($os->getProduto(), $os->getPecas());
        if ($erroPecas !== null) {
            return Response::error($erroPecas, 422, ['pecas' => $erroPecas]);
        }

        $this->repository->begin();

        try {
            $clienteId = $this->sincronizarCliente($os);
            $this->repository->atualizar($os, $clienteId);

            $this->persistirPecas($osId, $os->getPecas(), true);
            $this->persistirDiagnosticos($osId, $os->getDiagnosticos());
            $this->repository->atualizarStatusBanco($osId);

            $this->repository->commit();

            return Response::ok(['os' => $osId], 'OS atualizada com sucesso!');
        } catch (\Throwable $e) {
            $this->repository->rollback();
            return Response::error($e->getMessage(), 400);
        }
    }

    public function buscarPorId(int $os): array
    {
        if ($os <= 0) {
            return Response::error('OS inválida.', 400);
        }

        $dados = $this->repository->buscarPorId($os);
        if (!$dados) {
            return Response::notFound('OS não encontrada.');
        }

        $dados['data_conserto'] = $existente['data_conserto'] ?? null;

        if ($this->ehTecnico()) {
            $dados['nome_consumidor']     = '';
            $dados['cpf_consumidor']      = '';
            $dados['cep_consumidor']      = '';
            $dados['endereco_consumidor'] = '';
            $dados['bairro_consumidor']   = '';
            $dados['numero_consumidor']   = '';
            $dados['cidade_consumidor']   = '';
            $dados['estado_consumidor']   = '';
        }

        return Response::ok($dados);
    }

    public function listarTodos(): array
    {
        return Response::ok($this->repository->listarTodos());
    }

    public function filtrar(array $filtros): array
    {
        $filtrosSanitizados = [
            'os'            => Sanitizer::nullableInt($filtros['os'] ?? null),
            'nomeCliente'   => Sanitizer::string($filtros['nomeCliente'] ?? ''),
            'dataInicio'    => Sanitizer::date($filtros['dataInicio'] ?? ''),
            'dataFim'       => Sanitizer::date($filtros['dataFim'] ?? ''),
            'status_os'     => Sanitizer::nullableInt($filtros['status_os'] ?? null),
            'status_codigo' => Sanitizer::string($filtros['status_codigo'] ?? ''),
        ];

        return Response::ok($this->repository->filtrarOrdens($filtrosSanitizados));
    }

    public function painelTecnico(array $filtros = []): array
    {
        $tecnicoId = !empty($filtros['apenas_minhas']) ? $this->usuario : null;
        return Response::ok($this->repository->painelTecnico($tecnicoId));
    }

    public function consertar(int $os): array
    {
        if ($os <= 0) {
            return Response::error('OS inválida.', 400);
        }

        $existente = $this->repository->buscarPorId($os);
        if (!$existente) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $existente['status_codigo'] ?? 'aguardando_analise';
        if (!empty($existente['data_conserto'])) {
            return Response::alert('Esta OS já foi marcada como consertada.');
        }
        if (in_array($statusCodigo, self::STATUS_FINALIZADOS, true)) {
            return Response::error('Não é possível marcar conserto em OS finalizada.', 422);
        }
        if ($statusCodigo === 'cancelada') {
            return Response::error('Não é possível marcar conserto em OS cancelada.', 422);
        }

        $ok = $this->repository->consertar($os);
        if (!$ok) {
            return Response::error('Erro ao registrar conserto da OS.', 500);
        }

        $this->repository->atualizarStatusBanco($os);
        $atualizada = $this->repository->buscarPorId($os);

        return Response::ok([
            'os'               => $os,
            'data_conserto'    => $atualizada['data_conserto'] ?? date('Y-m-d'),
            'status_codigo'    => $atualizada['status_codigo'] ?? 'aguardando_retirada',
            'status_descricao' => $atualizada['status_descricao'] ?? 'Aguardando Retirada',
        ], 'OS marcada como consertada com sucesso!');
    }

    public function finalizar(int $os): array
    {
        $dados['data_conserto'] = $existente['data_conserto'] ?? null;

        if ($this->ehTecnico()) {
            return Response::forbidden('Técnicos não têm permissão para finalizar OS.');
        }

        if ($os <= 0) {
            return Response::error('OS inválida.', 400);
        }

        $existente = $this->repository->buscarPorId($os);
        if (!$existente) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $existente['status_codigo'] ?? 'aguardando_analise';
        if (!empty($existente['data_conserto'])) {
            return Response::alert('Esta OS já foi marcada como consertada.');
        }
        if (in_array($statusCodigo, self::STATUS_FINALIZADOS, true)) {
            return Response::alert('Esta OS já está finalizada.');
        }
        if ($statusCodigo === 'cancelada') {
            return Response::error('Não é possível finalizar uma OS cancelada.', 422);
        }
        if (empty($existente['data_conserto'])) {
            return Response::error('Não é possível finalizar a OS sem marcar como consertada primeiro.', 422);
        }
        if ($this->orcamentoRepository->existePendentePorOs($os)) {
            return Response::error('Não é possível finalizar a OS enquanto existir orçamento pendente de aprovação.', 422);
        }

        $ok = $this->repository->finalizar($os);
        if (!$ok) {
            return Response::error('Erro ao finalizar OS.', 500);
        }

        $this->repository->atualizarStatusBanco($os);
        $atualizada = $this->repository->buscarPorId($os);

        return Response::ok([
            'os'               => $os,
            'status_codigo'    => $atualizada['status_codigo'] ?? '',
            'status_descricao' => $atualizada['status_descricao'] ?? '',
        ], 'OS finalizada com sucesso!');
    }

    public function cancelar(int $os): array
    {
        $dados['data_conserto'] = $existente['data_conserto'] ?? null;

        if ($this->ehTecnico()) {
            return Response::forbidden('Técnicos não têm permissão para cancelar OS.');
        }

        if ($os <= 0) {
            return Response::error('OS inválida.', 400);
        }

        $existente = $this->repository->buscarPorId($os);
        if (!$existente) {
            return Response::notFound('OS não encontrada.');
        }

        $statusCodigo = $existente['status_codigo'] ?? 'aguardando_analise';
        if ($statusCodigo === 'cancelada') {
            return Response::alert('Esta OS já está cancelada.');
        }
        if (in_array($statusCodigo, self::STATUS_FINALIZADOS, true)) {
            return Response::error('Não é possível cancelar uma OS finalizada.', 422);
        }

        $ok = $this->repository->cancelar($os);
        if (!$ok) {
            return Response::error('Erro ao cancelar OS.', 500);
        }

        $this->repository->atualizarStatusBanco($os);
        $atualizada = $this->repository->buscarPorId($os);

        return Response::ok([
            'os'               => $os,
            'status_codigo'    => $atualizada['status_codigo'] ?? 'cancelada',
            'status_descricao' => $atualizada['status_descricao'] ?? 'Cancelada',
        ], 'OS cancelada com sucesso!');
    }

    public function osPress(int $os): array
    {
        if ($os <= 0) {
            return Response::error('OS inválida.', 400);
        }

        $resultado = $this->repository->osPress($os);
        if (!$resultado) {
            return Response::notFound('Ordem de Serviço não encontrada.');
        }

        $dados['data_conserto'] = $existente['data_conserto'] ?? null;

        if ($this->ehTecnico()) {
            $resultado['nome_consumidor']     = '';
            $resultado['cpf_consumidor']      = '';
            $resultado['cep_consumidor']      = '';
            $resultado['endereco_consumidor'] = '';
            $resultado['bairro_consumidor']   = '';
            $resultado['numero_consumidor']   = '';
            $resultado['cidade_consumidor']   = '';
            $resultado['estado_consumidor']   = '';
            $resultado['orcamentos']          = [];
        }

        return Response::ok($resultado);
    }

    public function listarStatus(): array
    {
        return Response::ok($this->repository->listarStatus());
    }

    private function ehTecnico(): bool
    {
        $permissoes = Autenticador::getPermissoes();
        return !empty($permissoes['tecnico']);
    }

    private function validarPecasListaBasica(int $produto, array $pecas): ?string
    {
        foreach ($pecas as $item) {
            $peca = (int) ($item['peca'] ?? 0);
            if ($peca <= 0) {
                continue;
            }

            if (!$this->listaBasicaRepository->existeVinculo($produto, $peca)) {
                $nomePeca = $this->pecaRepository->buscarCodigoDescricaoPorId($peca) ?? "#{$peca}";
                return "A peça '{$nomePeca}' não pertence ao produto selecionado.";
            }
        }

        return null;
    }

    private function sincronizarCliente(Os $os): int
    {
        $cpf       = $os->getCpfConsumidor();
        $nome      = $os->getNomeConsumidor();
        $existente = $this->clienteRepository->buscarPorCpfOuNome($cpf, $nome);

        if ($existente) {
            $clienteId = (int) $existente['cliente'];
            if ($existente['nome'] !== $nome || $existente['cpf'] !== $cpf) {
                $this->clienteRepository->atualizarNomeCpf($clienteId, $nome, $cpf);
            }
            return $clienteId;
        }

        $cliente = new Cliente([
            'nome'     => $nome,
            'cpf'      => $cpf,
            'cep'      => $os->getCepConsumidor(),
            'endereco' => $os->getEnderecoConsumidor(),
            'bairro'   => $os->getBairroConsumidor(),
            'numero'   => $os->getNumeroConsumidor(),
            'cidade'   => $os->getCidadeConsumidor(),
            'estado'   => $os->getEstadoConsumidor(),
        ], $this->posto);

        $novoId = $this->clienteRepository->inserir($cliente);
        if (!$novoId) {
            throw new \RuntimeException('Erro ao cadastrar cliente.');
        }

        return $novoId;
    }

    private function persistirPecas(int $osId, array $pecas, bool $modoEdicao): void
    {
        foreach ($pecas as $item) {
            $peca             = (int) ($item['peca'] ?? 0);
            $quantidade       = (int) ($item['quantidade'] ?? 0);
            $servicoRealizado = (int) ($item['servico_realizado'] ?? 0);
            $baixarEstoque    = !empty($item['baixar_estoque']) && in_array($item['baixar_estoque'], [true, 't', '1', 1, 'true'], true);

            if ($peca <= 0 || $quantidade <= 0 || $servicoRealizado <= 0) {
                continue;
            }

            $existenteItem = $modoEdicao ? $this->itemRepository->buscarPorOsEPeca($osId, $peca) : null;
            $jaUsouEstoque = false;

            if ($existenteItem) {
                $osItemId      = (int) $existenteItem['os_item'];
                $jaUsouEstoque = ($existenteItem['usou_estoque'] === 't' || $existenteItem['usou_estoque'] === true);

                if (!$jaUsouEstoque) {
                    $this->itemRepository->atualizarPorOsEPeca($osId, $peca, $quantidade, $servicoRealizado);
                } else {
                    $quantidade       = (int) $existenteItem['quantidade'];
                    $servicoRealizado = (int) $existenteItem['servico_realizado'];
                }
            } else {
                $osItemId = (int) $this->itemRepository->inserir($osId, $peca, $quantidade, $servicoRealizado);
            }

            if (!$jaUsouEstoque && $baixarEstoque && $this->servicoRepository->usaEstoque($servicoRealizado)) {
                $motivo  = $modoEdicao ? "Baixa de estoque na OS {$osId}" : "Peça lançada na OS {$osId}";
                $estoque = new Estoque([
                    'peca'   => $peca,
                    'tipo'   => 'S',
                    'qtde'   => $quantidade,
                    'os'     => $osId,
                    'motivo' => $motivo,
                ], $this->posto);

                $resEstoque = $this->estoqueRepository->lancar($estoque);
                if (empty($resEstoque['ok'])) {
                    throw new \RuntimeException($resEstoque['message'] ?? 'Erro ao movimentar estoque da peça.');
                }

                $this->itemRepository->marcarUsouEstoque($osItemId, $osId);
            }
        }
    }

    private function persistirDiagnosticos(int $osId, array $diagnosticos): void
    {
        foreach ($diagnosticos as $defeitoId) {
            $defeito = (int) $defeitoId;
            if ($defeito <= 0) {
                continue;
            }

            if ($this->diagnosticoRepository->existe($osId, $defeito)) {
                continue;
            }

            if ($this->defeitoRepository->buscarPorId($defeito)) {
                $this->diagnosticoRepository->inserir($osId, $defeito);
            }
        }
    }
}
