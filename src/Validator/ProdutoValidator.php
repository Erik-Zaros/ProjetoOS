<?php

declare(strict_types=1);

namespace App\Validator;

class ProdutoValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'codigo'    => true,
        'descricao' => true,
        'ativo'     => false,
    ];

    public const LABELS = [
        'produto'   => 'ID do Produto',
        'codigo'    => 'Código',
        'descricao' => 'Descrição',
        'ativo'     => 'Ativo',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['produto'] ?? 0))) {
            $erros['produto'] = 'ID do produto é obrigatório para atualização.';
        }

        static::validarTamanhoMax($erros, $dados, 'codigo', 50);
        static::validarTamanhoMax($erros, $dados, 'descricao', 255);

        return $erros;
    }
}
