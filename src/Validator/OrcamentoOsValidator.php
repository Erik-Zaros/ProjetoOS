<?php

declare(strict_types=1);

namespace App\Validator;

use App\Sanitizer\Sanitizer;

class OrcamentoOsValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'os'             => true,
        'horas'          => true,
        'tabela_preco'   => false,
        'desconto'       => false,
        'obs_interno'    => false,
        'nome_aprovador' => true,
        'cpf_aprovador'  => true,
    ];

    public const LABELS = [
        'os'             => 'OS',
        'horas'          => 'Horas',
        'tabela_preco'   => 'Tabela de Preço',
        'desconto'       => 'Desconto',
        'obs_interno'    => 'Observação Interna',
        'nome_aprovador' => 'Nome do Aprovador',
        'cpf_aprovador'  => 'CPF do Aprovador',
    ];

    public static function validarSalvar(array $dados): array
    {
        $erros = static::validarObrigatorios($dados, ['nome_aprovador', 'cpf_aprovador']);

        if ((int) ($dados['os'] ?? 0) <= 0) {
            $erros['os'] = 'OS inválida.';
        }

        if (isset($dados['horas']) && (int) $dados['horas'] < 0) {
            $erros['horas'] = 'Quantidade de horas não pode ser negativa.';
        }

        $pecas = $dados['pecas'] ?? [];
        if (is_string($pecas) && $pecas !== '') {
            $decoded = json_decode($pecas, true);
            $pecas   = is_array($decoded) ? $decoded : [];
        }

        if (!empty($pecas) && (int) ($dados['tabela_preco'] ?? 0) <= 0) {
            $erros['tabela_preco'] = 'Selecione a Tabela de Preço para precificar as peças.';
        }

        $tipoDesc = strtolower(trim((string) ($dados['tipo_desconto'] ?? 'valor')));
        $desconto = (float) str_replace(',', '.', (string) ($dados['desconto'] ?? 0));

        if ($desconto < 0) {
            $erros['desconto'] = 'O desconto não pode ser negativo.';
        } elseif ($tipoDesc === 'percentual' && $desconto > 100) {
            $erros['desconto'] = 'O desconto percentual não pode ultrapassar 100%.';
        }

        return $erros;
    }

    public static function validarDecisao(array $dados): array
    {
        $decisao = strtolower(trim((string) ($dados['decisao'] ?? '')));
        $erros   = [];

        if ((int) ($dados['orcamento_os'] ?? 0) <= 0) {
            $erros['orcamento_os'] = 'Orçamento inválido.';
        }

        if (!in_array($decisao, ['aprovar', 'reprovar', 'cancelar'], true)) {
            $erros['decisao'] = 'Decisão inválida.';
        }

        if ($decisao === 'aprovar') {
            $errosObr = static::validarObrigatorios($dados, ['os', 'horas']);
            $erros    = array_merge($erros, $errosObr);

            $cpf = Sanitizer::onlyDigits($dados['cpf_aprovador'] ?? '');
            if ($cpf !== '' && !static::cpfValido($cpf)) {
                $erros['cpf_aprovador'] = 'CPF do aprovador inválido.';
            }
        }

        return $erros;
    }
}
