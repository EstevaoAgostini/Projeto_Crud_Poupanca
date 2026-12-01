<?php

class DepositoSaqueController
{
    public function depositar(): void
    {
        $this->movimentar('DEPOSITO');
    }

    public function sacar(): void
    {
        $this->movimentar('SAQUE');
    }

    private function movimentar(string $tipo): void
    {
        Resposta::exigirMetodo('POST');
        $idUsuario = Sessao::exigirLogin();
        $dados = Resposta::entrada();
        $centavos = Validacao::lerValor(Validacao::pegar($dados, 'valor', null));

        $saldo = (new Transacao(Database::conectar()))->movimentar($idUsuario, $tipo, $centavos);
        Resposta::enviar(['ok' => true, 'saldo' => $saldo]);
    }
}
