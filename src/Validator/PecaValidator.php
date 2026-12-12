<?php

declare(strict_types=1);

namespace App\Validator;

class PecaValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'codigo'    => true,
        'descricao' => true,
        'ativo'     => false,
    ];

    public const LABELS = [
        'peca'      => 'ID da Peça',
        'codigo'    => 'Código',
        'descricao' => 'Descrição',
        'ativo'     => 'Ativo',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['peca'] ?? 0))) {
            $erros['peca'] = 'ID da peça é obrigatório para atualização.';
        }

        static::validarTamanhoMax($erros, $dados, 'codigo', 50);
        static::validarTamanhoMax($erros, $dados, 'descricao', 255);

        return $erros;
    }
}
