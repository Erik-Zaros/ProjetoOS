<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\TabelaPrecoItem;
use App\Repository\TabelaPrecoItemRepository;
use App\Repository\TabelaPrecoRepository;
use App\Repository\ProdutoRepository;
use App\Repository\PecaRepository;
use App\Response\Response;
use App\Validator\TabelaPrecoItemValidator;

class TabelaPrecoItemService
{
    private TabelaPrecoItemRepository $repo;
    private TabelaPrecoRepository $tabelaRepo;
    private ProdutoRepository $produtoRepo;
    private PecaRepository $pecaRepo;

    public function __construct(int $posto, ?int $usuario = null)
    {
        $this->repo        = new TabelaPrecoItemRepository($posto, $usuario);
        $this->tabelaRepo  = new TabelaPrecoRepository($posto, $usuario);
        $this->produtoRepo = new ProdutoRepository($posto, $usuario);
        $this->pecaRepo    = new PecaRepository($posto, $usuario);
    }

    public function listarTabelasAtivas(): array
    {
        return Response::ok($this->tabelaRepo->listarAtivos(), 'Tabelas carregadas com sucesso.');
    }

    public function listarPorItem(string $tipo, int $itemId): array
    {
        if (!in_array($tipo, ['produto', 'peca'], true) || $itemId <= 0) {
            return Response::validationError(['item' => 'Informe o tipo e o item válido.']);
        }

        return Response::ok($this->repo->listarPorItem($tipo, $itemId), 'Valores carregados com sucesso.');
    }

    public function salvar(array $dados): array
    {
        $erros = TabelaPrecoItemValidator::validar($dados);
        if (!empty($erros)) {
            return Response::validationError($erros);
        }

        $tabelaPreco = (int) $dados['tabela_preco'];
        if (!$this->tabelaRepo->buscarPorId($tabelaPreco)) {
            return Response::notFound('Tabela de preço não encontrada.');
        }

        $produto = isset($dados['produto']) && (int) $dados['produto'] > 0 ? (int) $dados['produto'] : null;
        $peca    = isset($dados['peca']) && (int) $dados['peca'] > 0 ? (int) $dados['peca'] : null;

        if ($produto !== null && !$this->produtoRepo->buscarPorId($produto)) {
            return Response::notFound('Produto não encontrado.');
        }
        if ($peca !== null && !$this->pecaRepo->buscarPorId($peca)) {
            return Response::notFound('Peça não encontrada.');
        }

        $valor = round((float) str_replace(',', '.', (string) $dados['valor']), 2);
        $existente = $this->repo->buscarPorChave($tabelaPreco, $produto, $peca);

        if ($existente) {
            $id = (int) $existente['tabela_preco_item'];
            $ok = $this->repo->atualizarValor($id, $valor, [
                'tabela_preco' => $existente['tabela_preco'],
                'produto'      => $existente['produto'],
                'peca'         => $existente['peca'],
                'valor'        => $existente['valor'],
            ]);

            if ($ok) {
                return Response::ok(['tabela_preco_item' => $id], 'Valor da tabela atualizado com sucesso!');
            }

            return Response::error('Erro ao atualizar valor na tabela de preço.', 500);
        }

        $item = new TabelaPrecoItem([
            'tabela_preco' => $tabelaPreco,
            'produto'      => $produto,
            'peca'         => $peca,
            'valor'        => $valor,
        ]);

        $novoId = $this->repo->inserir($item);
        if ($novoId) {
            return Response::created(['tabela_preco_item' => $novoId], 'Valor cadastrado na tabela com sucesso!');
        }

        return Response::error('Erro ao cadastrar valor na tabela de preço.', 500);
    }

    public function importarArquivo(string $caminhoArquivo, string $nomeOriginal): array
    {
        if ($caminhoArquivo === '' || !is_file($caminhoArquivo)) {
            return Response::validationError(['arquivo' => 'Selecione um arquivo CSV ou TXT válido.']);
        }

        $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            return Response::validationError(['arquivo' => 'Formato inválido. Envie apenas arquivo .csv ou .txt.']);
        }

        $handle = fopen($caminhoArquivo, 'r');
        if ($handle === false) {
            return Response::error('Não foi possível abrir o arquivo para leitura.', 500);
        }

        $totalLinhas = 0;
        $importados  = 0;
        $erros       = [];
        $numeroLinha = 0;

        while (($linhaRaw = fgets($handle)) !== false) {
            $numeroLinha++;

            if ($numeroLinha === 1) {
                $linhaRaw = preg_replace('/^\xEF\xBB\xBF/', '', $linhaRaw);
            }

            $linhaLimpa = trim($linhaRaw);
            if ($linhaLimpa === '') {
                continue;
            }

            $colunas = str_getcsv($linhaLimpa, ';');

            if ($numeroLinha === 1 && isset($colunas[0]) && strtolower(trim($colunas[0])) === 'produto_ou_peca') {
                continue;
            }

            $totalLinhas++;

            if (count($colunas) < 5) {
                $erros[] = [
                    'linha'    => $numeroLinha,
                    'mensagem' => 'Quantidade de colunas inválida. Esperado: produto_ou_peca;codigo;descricao;tabela;valor.',
                ];
                continue;
            }

            $tipo      = strtolower(trim((string) $colunas[0]));
            $codigo    = trim((string) $colunas[1]);
            $descricao = trim((string) $colunas[2]);
            $tabelaTxt = trim((string) $colunas[3]);
            $valorTxt  = str_replace(',', '.', trim((string) $colunas[4]));

            if (!in_array($tipo, ['produto', 'peca'], true)) {
                $erros[] = [
                    'linha'    => $numeroLinha,
                    'mensagem' => 'Tipo inválido ("' . $colunas[0] . '"). Use "produto" ou "peca".',
                ];
                continue;
            }

            if ($codigo === '') {
                $erros[] = [
                    'linha'    => $numeroLinha,
                    'mensagem' => 'Código não informado.',
                ];
                continue;
            }

            if ($tabelaTxt === '') {
                $erros[] = [
                    'linha'    => $numeroLinha,
                    'mensagem' => 'Tabela de preço não informada.',
                ];
                continue;
            }

            if ($valorTxt === '' || !is_numeric($valorTxt) || (float) $valorTxt < 0) {
                $erros[] = [
                    'linha'    => $numeroLinha,
                    'mensagem' => 'Valor inválido ("' . $colunas[4] . '").',
                ];
                continue;
            }

            $tabelaObj = $this->tabelaRepo->buscarPorDescricaoOuCodigo($tabelaTxt);
            if (!$tabelaObj) {
                $erros[] = [
                    'linha'    => $numeroLinha,
                    'mensagem' => 'Tabela de preço "' . $tabelaTxt . '" não encontrada.',
                ];
                continue;
            }

            $produtoId = null;
            $pecaId    = null;

            if ($tipo === 'produto') {
                $prod = $this->produtoRepo->buscarPorCodigo($codigo);
                if (!$prod && $descricao !== '') {
                    $prod = $this->produtoRepo->buscarPorCodigoEDescricao($codigo, $descricao);
                }
                if (!$prod) {
                    $erros[] = [
                        'linha'    => $numeroLinha,
                        'mensagem' => 'Produto código "' . $codigo . '" não encontrado.',
                    ];
                    continue;
                }
                $produtoId = $prod->getId();
            } else {
                $peca = $this->pecaRepo->buscarPorCodigo($codigo);
                if (!$peca && $descricao !== '') {
                    $peca = $this->pecaRepo->buscarPorCodigoEDescricao($codigo, $descricao);
                }
                if (!$peca) {
                    $erros[] = [
                        'linha'    => $numeroLinha,
                        'mensagem' => 'Peça código "' . $codigo . '" não encontrada.',
                    ];
                    continue;
                }
                $pecaId = $peca->getId();
            }

            $resSalvar = $this->salvar([
                'tabela_preco' => $tabelaObj->getId(),
                'produto'      => $produtoId,
                'peca'         => $pecaId,
                'valor'        => (float) $valorTxt,
            ]);

            if (!empty($resSalvar['success'])) {
                $importados++;
            } else {
                $erros[] = [
                    'linha'    => $numeroLinha,
                    'mensagem' => $resSalvar['message'] ?? 'Falha ao gravar registro.',
                ];
            }
        }

        fclose($handle);

        $resultado = [
            'total_linhas' => $totalLinhas,
            'importados'   => $importados,
            'total_erros'  => count($erros),
            'erros'        => $erros,
        ];

        if ($totalLinhas === 0) {
            return Response::alert('O arquivo não possui linhas de dados para importar.', [], 200, $resultado);
        }

        if (count($erros) > 0 && $importados === 0) {
            return Response::alert('Nenhum registro foi importado. Verifique os erros encontrados.', [], 200, $resultado);
        }

        if (count($erros) > 0) {
            return Response::ok($resultado, "Importação concluída parcialmente: {$importados} registro(s) importado(s) e " . count($erros) . ' erro(s).');
        }

        return Response::ok($resultado, "Importação concluída com sucesso: {$importados} registro(s) importado(s).");
    }
}
