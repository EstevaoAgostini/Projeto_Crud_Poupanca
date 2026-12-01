<?php

class ContaController
{
    public function painel(): void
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

    public function perfil(): void
    {
        Resposta::exigirMetodo('GET');
        $idUsuario = Sessao::exigirLogin();

        $perfil = (new Usuario(Database::conectar()))->perfil($idUsuario);
        if (!$perfil) Resposta::erro('Sessão inválida. Faça login novamente.', 401);

        Resposta::enviar(['ok' => true, 'perfil' => $perfil]);
    }

    public function sessao(): void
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
