<?php

declare(strict_types=1);

namespace App\Validator;

class TipoAtendimentoValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'codigo'    => true,
        'descricao' => true,
        'ativo'     => false,
    ];

    public const LABELS = [
        'tipo_atendimento' => 'ID do Tipo de Atendimento',
        'codigo'           => 'Código',
        'descricao'        => 'Descrição',
        'ativo'            => 'Ativo',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['tipo_atendimento'] ?? 0))) {
            $erros['tipo_atendimento'] = 'ID do tipo de atendimento é obrigatório para atualização.';
        }

        static::validarTamanhoMax($erros, $dados, 'codigo', 50);
        static::validarTamanhoMax($erros, $dados, 'descricao', 50);

        return $erros;
    }
}
