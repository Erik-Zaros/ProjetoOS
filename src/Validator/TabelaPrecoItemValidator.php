<?php

declare(strict_types=1);

namespace App\Validator;

class TabelaPrecoItemValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'tabela_preco' => true,
        'valor'        => true,
    ];

    public const LABELS = [
        'tabela_preco' => 'Tabela de Preço',
        'valor'        => 'Valor',
        'produto'      => 'Produto',
        'peca'         => 'Peça',
    ];

    public static function validar(array $dados): array
    {
        $erros = static::validarObrigatorios($dados);

        $produto = (int) ($dados['produto'] ?? 0);
        $peca    = (int) ($dados['peca'] ?? 0);

        if (($produto > 0 && $peca > 0) || ($produto <= 0 && $peca <= 0)) {
            $erros['item'] = 'Selecione um Produto ou uma Peça.';
        }

        if (isset($dados['tabela_preco']) && (int) $dados['tabela_preco'] <= 0) {
            $erros['tabela_preco'] = 'Selecione uma Tabela de Preço válida.';
        }

        if (isset($dados['valor'])) {
            $valorStr = str_replace(',', '.', trim((string) $dados['valor']));
            if ($valorStr === '' || !is_numeric($valorStr) || (float) $valorStr < 0) {
                $erros['valor'] = 'Informe um valor numérico válido maior ou igual a zero.';
            }
        }

        return $erros;
    }
}
