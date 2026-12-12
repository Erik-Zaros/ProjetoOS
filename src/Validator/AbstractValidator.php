<?php

declare(strict_types=1);

namespace App\Validator;

use App\Sanitizer\Sanitizer;

abstract class AbstractValidator
{
    public const CAMPOS_OBRIGATORIOS = [];
    public const LABELS = [];

    public static function isObrigatorio(string $campo): bool
    {
        return !empty(static::CAMPOS_OBRIGATORIOS[$campo]);
    }

    public static function getLabel(string $campo): string
    {
        return static::LABELS[$campo] ?? ucfirst(str_replace('_', ' ', $campo));
    }

    public static function labelObrigatorio(string $campo, ?string $label = null): string
    {
        $texto = htmlspecialchars($label ?? static::getLabel($campo), ENT_QUOTES, 'UTF-8');
        if (static::isObrigatorio($campo)) {
            return $texto . ' <span class="text-danger fw-bold">*</span>';
        }

        return $texto;
    }

    public static function attrObrigatorio(string $campo): string
    {
        if (static::isObrigatorio($campo)) {
            $label = htmlspecialchars(static::getLabel($campo), ENT_QUOTES, 'UTF-8');
            return 'data-required="true" data-label="' . $label . '"';
        }

        return '';
    }

    public static function cardHeaderObrigatorio(): string
    {
        return '<span class="text-danger small fw-semibold ms-auto">*Campos Obrigatórios</span>';
    }

    public static function validarObrigatorios(array $dados, array $excluir = []): array
    {
        $erros = [];

        foreach (static::CAMPOS_OBRIGATORIOS as $campo => $obrigatorio) {
            if (!$obrigatorio || in_array($campo, $excluir, true)) {
                continue;
            }

            $valor = $dados[$campo] ?? '';
            if (is_string($valor)) {
                $valor = trim($valor);
            }

            if ($valor === '' || $valor === null || ($valor === 0 && !is_string($valor)) || $valor === '0') {
                if ($valor === '0' || $valor === 0) {
                    if (is_int($dados[$campo] ?? null) || in_array($campo, ['produto', 'tipo_atendimento', 'qtde'], true)) {
                        $label = static::getLabel($campo);
                        $erros[$campo] = "O campo '{$label}' é obrigatório.";
                    }
                    continue;
                }

                $label = static::getLabel($campo);
                $erros[$campo] = "O campo '{$label}' é obrigatório.";
            }
        }

        return $erros;
    }

    protected static function validarTamanhoMax(array &$erros, array $dados, string $campo, int $max): void
    {
        if (isset($erros[$campo])) {
            return;
        }

        $valor = (string) ($dados[$campo] ?? '');
        if ($valor !== '' && mb_strlen($valor, 'UTF-8') > $max) {
            $label = static::getLabel($campo);
            $erros[$campo] = "O campo '{$label}' não pode ultrapassar {$max} caracteres.";
        }
    }

    protected static function cpfValido(string $cpf): bool
    {
        $cpf = Sanitizer::onlyDigits($cpf);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int) $cpf[$i] * ($t + 1 - $i);
            }
            $digito = (10 * $soma) % 11 % 10;
            if ((int) $cpf[$t] !== $digito) {
                return false;
            }
        }

        return true;
    }

    protected static function cepValido(string $cep): bool
    {
        $digits = Sanitizer::onlyDigits($cep);
        return strlen($digits) === 8;
    }

    protected static function dataValida(string $data): bool
    {
        return Sanitizer::date($data) !== null;
    }
}
