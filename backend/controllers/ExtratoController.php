<?php

class ExtratoController
{
    public function listar()
    {
        Resposta::exigirMetodo('GET');
        $idUsuario = Sessao::exigirLogin();

        $tipo = (string) Validacao::pegar($_GET, 'tipo', '');

        if ($tipo !== '' && !in_array($tipo, ['DEPOSITO', 'SAQUE'], true)) {
            Resposta::erro('Tipo de movimentação inválido.');
        }

        $conexao = Database::conectar();
        $conta = (new ContaPoupanca($conexao))->carregar($idUsuario);
        if (!$conta) {
            $_SESSION = [];
            Resposta::erro('Sessão inválida. Faça login novamente.', 401);
        }

        $transacao = new Transacao($conexao);
        $totais = $transacao->somarPorTipo($conta['id_conta']);
        $lista = $transacao->listar($conta['id_conta'], null, null, $tipo);

        Resposta::enviar([
            'ok' => true,
            'depositos' => $totais['DEPOSITO'],
            'saques' => $totais['SAQUE'],
            'saldo_atual' => $conta['saldo'],
            'movimentacoes' => Transacao::formatar($lista),
        ]);
    }
}
