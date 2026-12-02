<?php

class DepositoSaqueController
{
    public function depositar()
    {
        $this->movimentar('DEPOSITO');
    }

    public function sacar()
    {
        $this->movimentar('SAQUE');
    }

    private function movimentar($tipo)
    {
        Resposta::exigirMetodo('POST');
        $idUsuario = Sessao::exigirLogin();
        $dados = Resposta::entrada();
        $centavos = Validacao::lerValor(Validacao::pegar($dados, 'valor', null));

        $saldo = (new Transacao(Database::conectar()))->movimentar($idUsuario, $tipo, $centavos);
        Resposta::enviar(['ok' => true, 'saldo' => $saldo]);
    }
}
