<?php

declare(strict_types=1);

namespace App\Validator;

use App\Sanitizer\Sanitizer;

class ClienteValidator extends AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [
        'cpf'      => true,
        'nome'     => true,
        'cep'      => false,
        'endereco' => false,
        'bairro'   => false,
        'numero'   => false,
        'cidade'   => false,
        'estado'   => false,
    ];

    public const LABELS = [
        'cliente'  => 'ID do Cliente',
        'cpf'      => 'CPF',
        'nome'     => 'Nome',
        'cep'      => 'CEP',
        'endereco' => 'Endereço',
        'bairro'   => 'Bairro',
        'numero'   => 'Número',
        'cidade'   => 'Cidade',
        'estado'   => 'Estado',
    ];

    public static function validar(array $dados, bool $exigirId = false): array
    {
        $erros = static::validarObrigatorios($dados);

        if ($exigirId && empty((int) ($dados['cliente'] ?? 0))) {
            $erros['cliente'] = 'ID do cliente é obrigatório para atualização.';
        }

        if (!isset($erros['cpf']) && !static::cpfValido((string) ($dados['cpf'] ?? ''))) {
            $erros['cpf'] = 'CPF inválido.';
        }

        $cep = Sanitizer::onlyDigits($dados['cep'] ?? '');
        if ($cep !== '' && strlen($cep) !== 8) {
            $erros['cep'] = 'CEP deve ter 8 dígitos.';
        }

        static::validarTamanhoMax($erros, $dados, 'nome', 255);
        static::validarTamanhoMax($erros, $dados, 'endereco', 255);
        static::validarTamanhoMax($erros, $dados, 'bairro', 255);
        static::validarTamanhoMax($erros, $dados, 'numero', 10);
        static::validarTamanhoMax($erros, $dados, 'cidade', 255);
        static::validarTamanhoMax($erros, $dados, 'estado', 10);

        return $erros;
    }
}
