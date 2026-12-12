<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\Autenticador;
use App\Service\TabelaPrecoItemService;
use App\Response\Response;

class TabelaPrecoItemController
{
    private TabelaPrecoItemService $service;

    public function __construct()
    {
        $this->service = new TabelaPrecoItemService(
            Autenticador::getPosto(),
            Autenticador::getUsuario()
        );
    }

    public function listarTabelas(): array
    {
        return $this->service->listarTabelasAtivas();
    }

    public function listar(array $dados): array
    {
        $tipo   = (string) ($dados['tipo'] ?? '');
        $itemId = (int) ($dados['item_id'] ?? 0);

        return $this->service->listarPorItem($tipo, $itemId);
    }

    public function salvar(array $dados): array
    {
        return $this->service->salvar($dados);
    }

    public function importar(): array
    {
        if (!isset($_FILES['arquivo']) || !is_array($_FILES['arquivo'])) {
            return Response::validationError(['arquivo' => 'Nenhum arquivo enviado.']);
        }

        $arquivo = $_FILES['arquivo'];
        if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return Response::validationError(['arquivo' => 'Falha no upload do arquivo.']);
        }

        return $this->service->importarArquivo(
            (string) ($arquivo['tmp_name'] ?? ''),
            (string) ($arquivo['name'] ?? '')
        );
    }

    public function baixarModelo(): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="modelo_tabela_preco_item.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fwrite($out, "produto_ou_peca;codigo;descricao;tabela;valor\n");
        fwrite($out, "peca;1020;Motor Elétrico;VENDA;20.00\n");
        fwrite($out, "produto;2001;Lavadora Alta Pressão;VENDA;150.00\n");
        fclose($out);
    }
}
