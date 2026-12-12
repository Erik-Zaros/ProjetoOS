<?php

declare(strict_types=1);

namespace App\Service;

use App\Response\Response;
use App\Sanitizer\Sanitizer;

class CepService
{
    public static function buscar(string $cep): array
    {
        $cepLimpo = Sanitizer::onlyDigits($cep);

        if (!preg_match('/^\d{8}$/', $cepLimpo)) {
            return Response::error('CEP inválido. Informe 8 dígitos.', 422);
        }

        $cache = new Cache('cep', $cepLimpo);
        $dados = $cache->getFromCache();

        if (!empty($dados)) {
            $decoded = json_decode($dados, true);
            if (is_array($decoded) && empty($decoded['erro'])) {
                return Response::ok($decoded);
            }
        }

        $url      = "https://viacep.com.br/ws/{$cepLimpo}/json/";
        $response = @file_get_contents($url);

        if (!$response) {
            return Response::error('Erro ao consultar o CEP.', 502);
        }

        $retorno = json_decode($response, true);
        if (!is_array($retorno) || !empty($retorno['erro'])) {
            return Response::notFound('CEP não encontrado.');
        }

        $cache->writeCache($response);
        return Response::ok($retorno);
    }
}
