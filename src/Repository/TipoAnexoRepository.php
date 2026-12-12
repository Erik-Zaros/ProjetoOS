<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\TipoAnexo;

class TipoAnexoRepository extends BaseRepository
{
    public function resolverContextoId(string|int $contexto): int
    {
        if (is_int($contexto) || (is_string($contexto) && ctype_digit($contexto))) {
            return (int) $contexto;
        }

        $codigo = strtolower(trim((string) $contexto));
        if ($codigo === '') {
            return 0;
        }

        $id = $this->fetchValue(
            "SELECT contexto_anexo FROM tbl_contexto_anexo WHERE LOWER(codigo) = $1 AND ativo IS TRUE LIMIT 1",
            [$codigo],
            'contexto_anexo'
        );

        return $id !== null ? (int) $id : 0;
    }

    public function listarPorContexto(int $contextoAnexo): array
    {
        $sql = "
            SELECT tipo_anexo, codigo, descricao, contexto_anexo, ativo
            FROM tbl_tipo_anexo
            WHERE contexto_anexo = $1
              AND ativo IS TRUE
            ORDER BY descricao
        ";

        $rows = $this->fetchAll($sql, [$contextoAnexo]);
        return array_map([$this, 'tratar'], $rows);
    }

    public function tratar(array $row): TipoAnexo
    {
        return new TipoAnexo([
            'tipo_anexo'     => (int) $row['tipo_anexo'],
            'codigo'         => (string) ($row['codigo'] ?? ''),
            'descricao'      => $row['descricao'],
            'contexto_anexo' => isset($row['contexto_anexo']) ? (int) $row['contexto_anexo'] : 0,
            'ativo'          => $row['ativo'] === 't' || $row['ativo'] === true,
        ]);
    }
}
