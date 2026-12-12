<?php

declare(strict_types=1);

namespace App\Service;

use App\Auth\Autenticador;
use App\Auth\ControleAcesso;
use App\Model\Usuario;
use App\Repository\PostoRepository;
use App\Repository\UsuarioRepository;
use App\Response\Response;
use App\Validator\UsuarioValidator;

class UsuarioService
{
    private UsuarioRepository $repository;
    private PostoRepository $postoRepository;
    private int $posto;
    private int $usuarioLogado;

    public function __construct()
    {
        $this->posto           = (int) Autenticador::getPosto();
        $this->usuarioLogado   = (int) Autenticador::getUsuario();
        $this->repository      = new UsuarioRepository($this->posto, $this->usuarioLogado);
        $this->postoRepository = new PostoRepository($this->posto, $this->usuarioLogado);
    }

    public function cadastrar(array $dados): array
    {
        $permissoesLogado = Autenticador::getPermissoes();
        if (empty($permissoesLogado['master'])) {
            return Response::forbidden('Apenas usuários Master podem gerenciar usuários.');
        }

        $erros = UsuarioValidator::validar($dados, exigirSenha: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $dados['modulos'] = $this->filtrarModulosPermitidosNoPosto($dados['modulos'] ?? []);
        $usuario          = new Usuario($dados, $this->posto);
        $existente        = $this->repository->buscarPorLogin($usuario->getLogin());

        if ($existente) {
            return Response::error('Login já cadastrado!', 422, ['login' => 'Login já cadastrado!']);
        }

        $novoId = $this->repository->inserir($usuario);
        if (!$novoId) {
            return Response::error('Erro ao cadastrar usuário!', 500);
        }

        PermissaoCacheService::gravarUsuario(
            $novoId,
            $usuario->getModulos(),
            $usuario->getPermissoesArray()
        );

        return Response::created(['usuario' => $novoId], 'Usuário cadastrado com sucesso!');
    }

    public function atualizar(array $dados): array
    {
        $permissoesLogado = Autenticador::getPermissoes();
        if (empty($permissoesLogado['master'])) {
            return Response::forbidden('Apenas usuários Master podem gerenciar usuários.');
        }

        $erros = UsuarioValidator::validar($dados, exigirId: true);
        if (!empty($erros)) {
            return Response::validationError($erros, (string) reset($erros));
        }

        $idAlvo    = (int) ($dados['usuario'] ?? 0);
        $existente = $this->repository->buscarPorId($idAlvo);

        if (!$existente) {
            return Response::notFound('Usuário não encontrado.');
        }

        $dados['modulos'] = $this->filtrarModulosPermitidosNoPosto($dados['modulos'] ?? []);
        $usuario          = new Usuario($dados, $this->posto);

        if ($idAlvo === $this->usuarioLogado && !$usuario->isMaster()) {
            return Response::error('Você não pode remover a própria permissão de Master.', 422, ['perfil' => 'Não é permitido remover seu próprio perfil Master.']);
        }

        if ($idAlvo === $this->usuarioLogado && !$usuario->isAtivo()) {
            return Response::error('Você não pode inativar o próprio usuário.', 422);
        }

        if ($existente->isMaster() && (!$usuario->isMaster() || !$usuario->isAtivo())) {
            if ($this->repository->contarMastersAtivos($idAlvo) < 1) {
                return Response::error('O posto deve manter pelo menos um usuário Master ativo.', 422);
            }
        }

        $duplicado = $this->repository->buscarPorLogin($usuario->getLogin(), $usuario->getId());
        if ($duplicado) {
            return Response::error('Login já cadastrado!', 422, ['login' => 'Login já cadastrado!']);
        }

        $resultado = $this->repository->atualizar($usuario);
        if (!$resultado) {
            return Response::error('Erro ao atualizar usuário.', 500);
        }

        PermissaoCacheService::limparUsuario($idAlvo);
        PermissaoCacheService::gravarUsuario(
            $idAlvo,
            $usuario->getModulos(),
            $usuario->getPermissoesArray()
        );

        return Response::ok(['usuario' => $idAlvo], 'Usuário atualizado com sucesso!');
    }

    public function excluir(int $id): array
    {
        $permissoesLogado = Autenticador::getPermissoes();
        if (empty($permissoesLogado['master'])) {
            return Response::forbidden('Apenas usuários Master podem excluir usuários.');
        }

        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        if ($id === $this->usuarioLogado) {
            return Response::error('Você não pode excluir o próprio usuário.', 422);
        }

        $existente = $this->repository->buscarPorId($id);
        if (!$existente) {
            return Response::notFound('Usuário não encontrado.');
        }

        if ($existente->isMaster() && $this->repository->contarMastersAtivos($id) < 1) {
            return Response::error('Não é possível excluir o último usuário Master ativo do posto.', 422);
        }

        $ok = $this->repository->excluir($id);
        if (!$ok) {
            return Response::error('Não foi possível excluir o usuário (pode possuir vínculos no sistema).', 422);
        }

        PermissaoCacheService::limparUsuario($id);

        return Response::ok(['usuario' => $id], 'Usuário excluído com sucesso!');
    }

    public function buscarPorId(int $id): array
    {
        if ($id <= 0) {
            return Response::error('ID inválido.', 400);
        }

        $usuario = $this->repository->buscarPorId($id);
        if (!$usuario) {
            return Response::notFound('Usuário não encontrado.');
        }

        return Response::ok($usuario->toArray());
    }

    public function buscarPorIdDados(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->repository->buscarPorId($id)?->toArray();
    }

    public function listarTodos(): array
    {
        return Response::ok($this->repository->listarTodos());
    }

    public function listarModulosPosto(): array
    {
        $modulosPosto = PermissaoCacheService::lerModulosPosto($this->posto);
        if (empty($modulosPosto)) {
            $postoObj = $this->postoRepository->buscarPorId($this->posto);
            if ($postoObj) {
                $modulosPosto = $postoObj->getModulo();
                PermissaoCacheService::gravarModulosPosto($this->posto, $modulosPosto);
            }
        }

        return Response::ok(ControleAcesso::obterModulosDisponiveisParaPosto($this->posto));
    }

    private function filtrarModulosPermitidosNoPosto(mixed $modulosInformados): array
    {
        if (is_string($modulosInformados) && $modulosInformados !== '') {
            $decoded           = json_decode($modulosInformados, true);
            $modulosInformados = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($modulosInformados)) {
            $modulosInformados = [];
        }

        $modulosPosto = PermissaoCacheService::lerModulosPosto($this->posto);
        if (empty($modulosPosto)) {
            $postoObj = $this->postoRepository->buscarPorId($this->posto);
            if ($postoObj) {
                $modulosPosto = $postoObj->getModulo();
                PermissaoCacheService::gravarModulosPosto($this->posto, $modulosPosto);
            }
        }

        $resultado = [];
        foreach ($modulosPosto as $modKey => $modConfig) {
            if (empty($modConfig['ativo'])) {
                continue;
            }

            $telasPosto   = $modConfig['telas'] ?? [];
            $telasUsuario = [];
            $temTelaAtiva = false;

            foreach ($telasPosto as $telaKey => $telaAtivaPosto) {
                if (!$telaAtivaPosto) {
                    continue;
                }
                $marcada                = !empty($modulosInformados[$modKey]['telas'][$telaKey]);
                $telasUsuario[$telaKey] = $marcada;
                if ($marcada) {
                    $temTelaAtiva = true;
                }
            }

            $modAtivo = !empty($modulosInformados[$modKey]['ativo']) && $temTelaAtiva;
            if ($modAtivo) {
                $resultado[$modKey] = [
                    'ativo' => true,
                    'telas' => $telasUsuario,
                ];
            }
        }

        return $resultado;
    }
}
