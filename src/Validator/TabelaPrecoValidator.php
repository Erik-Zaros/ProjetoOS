<?php

declare(strict_types=1);

namespace App\Validator;

class TabelaPrecoValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'codigo'    => true,
        'descricao' => true,
        'ativo'     => false,
    ];

    public const LABELS = [
        'tabela_preco' => 'ID da Tabela de Preço',
        'codigo'       => 'Código',
        'descricao'    => 'Descrição',
        'ativo'        => 'Ativo',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['tabela_preco'] ?? 0))) {
            $erros['tabela_preco'] = 'ID da tabela de preço é obrigatório para atualização.';
        }

        static::validarTamanhoMax($erros, $dados, 'codigo', 50);
        static::validarTamanhoMax($erros, $dados, 'descricao', 255);

        return $erros;
    }
}
