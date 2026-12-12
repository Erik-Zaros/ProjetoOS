<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Repository\LogAuditorRepository;
use App\Response\Response;

final class LogAuditorService
{
    private const MAPA_CAMPOS = [
        'tipo_atendimento'   => 'SELECT descricao FROM tbl_tipo_atendimento WHERE tipo_atendimento = $1 LIMIT 1',
        'produto'            => "SELECT CONCAT(codigo, ' - ', descricao) FROM tbl_produto WHERE produto = $1 LIMIT 1",
        'peca'               => "SELECT CONCAT(codigo, ' - ', descricao) FROM tbl_peca WHERE peca = $1 LIMIT 1",
        'tecnico'            => 'SELECT nome FROM tbl_usuario WHERE usuario = $1 LIMIT 1',
        'usuario'            => 'SELECT nome FROM tbl_usuario WHERE usuario = $1 LIMIT 1',
        'status_os'          => 'SELECT descricao FROM tbl_status_os WHERE status_os = $1 LIMIT 1',
        'servico_realizado'  => 'SELECT descricao FROM tbl_servico_realizado WHERE servico_realizado = $1 LIMIT 1',
        'tabela_preco'       => 'SELECT descricao FROM tbl_tabela_preco WHERE tabela_preco = $1 LIMIT 1',
        'defeito_constatado' => 'SELECT descricao FROM tbl_defeito_constatado WHERE defeito_constatado = $1 LIMIT 1',
        'cliente'            => 'SELECT nome FROM tbl_cliente WHERE cliente = $1 LIMIT 1',
        'posto'              => 'SELECT nome FROM tbl_posto WHERE posto = $1 LIMIT 1',
        'tipo_anexo'         => 'SELECT descricao FROM tbl_tipo_anexo WHERE tipo_anexo = $1 LIMIT 1',
        'contexto_anexo'     => 'SELECT descricao FROM tbl_contexto_anexo WHERE contexto_anexo = $1 LIMIT 1',
    ];

    private LogAuditorRepository $repository;
    private int $posto;
    private int $usuario;
    private array $cacheDescricoes = [];

    public function __construct()
    {
        $this->posto      = (int) Autenticador::getPosto();
        $this->usuario    = (int) Autenticador::getUsuario();
        $this->repository = new LogAuditorRepository($this->posto, $this->usuario);
    }

    public function buscarPorRegistro(string $tabela, string $idRegistro): array
    {
        $tabela     = trim($tabela);
        $idRegistro = trim($idRegistro);

        if ($tabela === '' || $idRegistro === '') {
            return Response::error('Parâmetros inválidos para busca de log.', 400);
        }

        $logs = $this->repository->buscarPorRegistro($tabela, $idRegistro);

        foreach ($logs as &$log) {
            if (!empty($log['antes'])) {
                $antesDecoded = json_decode((string) $log['antes'], true);
                if (is_array($antesDecoded)) {
                    $log['antes'] = json_encode($this->enriquecerCampos($antesDecoded), JSON_UNESCAPED_UNICODE);
                }
            }

            if (!empty($log['depois'])) {
                $depoisDecoded = json_decode((string) $log['depois'], true);
                if (is_array($depoisDecoded)) {
                    $log['depois'] = json_encode($this->enriquecerCampos($depoisDecoded), JSON_UNESCAPED_UNICODE);
                }
            }
        }

        return Response::ok([
            'logs' => $logs,
        ]);
    }

    private function enriquecerCampos(array $dados): array
    {
        $resultado = [];

        foreach ($dados as $campo => $valor) {
            if ($campo === 'pecas' && is_array($valor)) {
                $nomesPecas = [];
                foreach ($valor as $pecaId) {
                    $idInt = (int) $pecaId;
                    if ($idInt > 0) {
                        $desc = $this->buscarDescricaoMapeada('peca', $idInt);
                        $nomesPecas[] = $desc !== null ? $desc : ('#' . $idInt);
                    }
                }
                $resultado[$campo] = $nomesPecas;
                continue;
            }

            if (isset(self::MAPA_CAMPOS[$campo]) && $valor !== null && $valor !== '' && is_numeric($valor)) {
                $idInt = (int) $valor;
                if ($idInt > 0) {
                    $desc = $this->buscarDescricaoMapeada($campo, $idInt);
                    $resultado[$campo] = $desc !== null ? $desc : $valor;
                    continue;
                }
            }

            if (is_string($valor)) {
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m)) {
                    $resultado[$campo] = "{$m[3]}/{$m[2]}/{$m[1]}";
                    continue;
                }
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2})/', $valor, $m)) {
                    $resultado[$campo] = "{$m[3]}/{$m[2]}/{$m[1]} {$m[4]}";
                    continue;
                }
            }

            $resultado[$campo] = $valor;
        }

        return $resultado;
    }

    private function buscarDescricaoMapeada(string $campo, int $id): ?string
    {
        $chave = $campo . ':' . $id;
        if (array_key_exists($chave, $this->cacheDescricoes)) {
            return $this->cacheDescricoes[$chave];
        }

        $sql  = self::MAPA_CAMPOS[$campo];
        $desc = $this->repository->resolverDescricao($sql, [$id]);
        $this->cacheDescricoes[$chave] = $desc;

        return $desc;
    }
}
