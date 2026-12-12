<?php

declare(strict_types=1);

namespace App\Validator;

class DefeitoConstatadoValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'codigo'    => true,
        'descricao' => true,
        'ativo'     => false,
    ];

    public const LABELS = [
        'defeito_constatado' => 'ID do Defeito Constatado',
        'codigo'             => 'Código',
        'descricao'          => 'Descrição',
        'ativo'              => 'Ativo',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['defeito_constatado'] ?? 0))) {
            $erros['defeito_constatado'] = 'ID do defeito constatado é obrigatório para atualização.';
        }

        static::validarTamanhoMax($erros, $dados, 'codigo', 50);
        static::validarTamanhoMax($erros, $dados, 'descricao', 255);

        return $erros;
    }
}
