<?php

declare(strict_types=1);

namespace App\Validator;

class RelatorioClienteValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'dataInicio' => true,
        'dataFim'    => true,
        'cpf'        => false,
        'nome'       => false,
        'cliente_os' => false,
    ];

    public const LABELS = [
        'dataInicio' => 'Data Início',
        'dataFim'    => 'Data Fim',
        'cpf'        => 'CPF/CNPJ',
        'nome'       => 'Nome',
        'cliente_os' => 'Cliente tem OS',
    ];

    public static function validar(array $dados): array
    {
        $erros = static::validarObrigatorios($dados);

        if (!isset($erros['dataInicio']) && !static::dataValida((string) ($dados['dataInicio'] ?? ''))) {
            $erros['dataInicio'] = 'Data de início inválida.';
        }

        if (!isset($erros['dataFim']) && !static::dataValida((string) ($dados['dataFim'] ?? ''))) {
            $erros['dataFim'] = 'Data fim inválida.';
        }

        return $erros;
    }
}
