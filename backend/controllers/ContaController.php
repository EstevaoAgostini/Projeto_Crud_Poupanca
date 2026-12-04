<?php

class ContaController
{
    public function painel()
    {
        Resposta::exigirMetodo('GET');
        $idUsuario = Sessao::exigirLogin();

        $conexao = Database::conectar();
        $conta = (new ContaPoupanca($conexao))->carregar($idUsuario);
        if (!$conta) {
            $_SESSION = [];
            Resposta::erro('Sessão inválida. Faça login novamente.', 401);
        }

        $inicioMes = date('Y-m-01 00:00:00');
        $proximoMes = date('Y-m-01 00:00:00', strtotime('first day of next month'));
        $transacao = new Transacao($conexao);
        $mes = $transacao->somarPorTipo($conta['id_conta'], $inicioMes, $proximoMes);

        Resposta::enviar([
            'ok' => true,
            'saldo' => $conta['saldo'],
            'mes' => ['depositos' => $mes['DEPOSITO'], 'saques' => $mes['SAQUE'], 'referencia' => date('Y-m-d')],
            'ultimas' => Transacao::formatar($transacao->ultimas($conta['id_conta'])),
        ]);
    }

    public function perfil()
    {
        $idUsuario = Sessao::exigirLogin();
        $metodo = $_SERVER['REQUEST_METHOD'];

        if ($metodo === 'PUT') {
            $dados = Resposta::entrada();
            $nome = trim((string) Validacao::pegar($dados, 'nome', ''));
            if (mb_strlen($nome) < 3 || mb_strlen($nome) > 100) {
                Resposta::erro('O nome deve ter entre 3 e 100 caracteres.');
            }

            $usuario = new Usuario(Database::conectar());
            if (!$usuario->atualizarNome($idUsuario, $nome)) {
                Resposta::erro('Não foi possível confirmar a alteração do nome. Tente novamente.', 500);
            }

            Resposta::enviar(['ok' => true, 'nome' => $nome]);
        }

        if ($metodo === 'DELETE') {
            $usuario = new Usuario(Database::conectar());
            if (!$usuario->excluir($idUsuario)) {
                Resposta::erro('Conta não encontrada.', 404);
            }

            Sessao::encerrar();
            Resposta::enviar(['ok' => true]);
        }

        Resposta::exigirMetodo('GET');

        $perfil = (new Usuario(Database::conectar()))->perfil($idUsuario);
        if (!$perfil) Resposta::erro('Sessão inválida. Faça login novamente.', 401);

        Resposta::enviar(['ok' => true, 'perfil' => $perfil]);
    }

    public function sessao()
    {
        Resposta::exigirMetodo('GET');
        $idUsuario = Sessao::exigirLogin();

        $conta = (new ContaPoupanca(Database::conectar()))->carregar($idUsuario);
        if (!$conta) {
            $_SESSION = [];
            Resposta::erro('Sessão inválida. Faça login novamente.', 401);
        }

        Resposta::enviar(['ok' => true, 'usuario' => [
            'nome' => $conta['nome'],
            'numero_conta' => $conta['numero_conta'],
            'saldo' => $conta['saldo'],
        ]]);
    }
}
