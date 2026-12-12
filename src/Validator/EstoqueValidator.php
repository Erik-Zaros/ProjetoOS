<?php

declare(strict_types=1);

namespace App\Validator;

class EstoqueValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'tipo'    => true,
        'qtde'    => true,
        'produto' => false,
        'peca'    => false,
        'os'      => false,
        'motivo'  => false,
    ];

    public const LABELS = [
        'tipo'    => 'Tipo',
        'qtde'    => 'Quantidade',
        'produto' => 'Produto',
        'peca'    => 'Peça',
        'os'      => 'OS',
        'motivo'  => 'Motivo',
    ];

    public static function validar(array $dados): array
    {
        $erros = static::validarObrigatorios($dados);

        $tipo = strtoupper(trim((string) ($dados['tipo'] ?? '')));
        if (!isset($erros['tipo']) && !in_array($tipo, ['E', 'S'], true)) {
            $erros['tipo'] = 'Tipo inválido. Informe Entrada (E) ou Saída (S).';
        }

        $qtde = (int) ($dados['qtde'] ?? 0);
        if (!isset($erros['qtde']) && $qtde <= 0) {
            $erros['qtde'] = 'A quantidade deve ser maior que zero.';
        }

        $produto = !empty($dados['produto']) ? (int) $dados['produto'] : null;
        $peca    = !empty($dados['peca']) ? (int) $dados['peca'] : null;

        if (($produto === null && $peca === null) || ($produto !== null && $peca !== null)) {
            $erros['item'] = 'Informe apenas um produto ou uma peça.';
        }

        static::validarTamanhoMax($erros, $dados, 'motivo', 200);

        return $erros;
    }
}
