<?php

declare(strict_types=1);

namespace App\Validator;

class ServicoRealizadoValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'descricao'   => true,
        'ativo'       => false,
        'usa_estoque' => false,
    ];

    public const LABELS = [
        'servico_realizado' => 'ID do Serviço Realizado',
        'descricao'         => 'Descrição',
        'ativo'             => 'Ativo',
        'usa_estoque'       => 'Usa Estoque',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['servico_realizado'] ?? 0))) {
            $erros['servico_realizado'] = 'ID do serviço realizado é obrigatório para atualização.';
        }

        static::validarTamanhoMax($erros, $dados, 'descricao', 50);

        return $erros;
    }
}
