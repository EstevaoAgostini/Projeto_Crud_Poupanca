<?php

class ExtratoController
{
    public function listar(): void
    {
        Resposta::exigirMetodo('GET');
        $idUsuario = Sessao::exigirLogin();

        $inicio = Validacao::validarData(Validacao::pegar($_GET, 'inicio', date('Y-m-01')));
        $fim = Validacao::validarData(Validacao::pegar($_GET, 'fim', date('Y-m-d')));
        $tipo = (string) Validacao::pegar($_GET, 'tipo', '');

        if ($inicio > $fim) Resposta::erro('A data inicial não pode ser maior que a data final.');
        if ($tipo !== '' && !in_array($tipo, ['DEPOSITO', 'SAQUE'], true)) {
            Resposta::erro('Tipo de movimentação inválido.');
        }

        $conexao = Database::conectar();
        $conta = (new ContaPoupanca($conexao))->carregar($idUsuario);
        if (!$conta) {
            $_SESSION = [];
            Resposta::erro('Sessão inválida. Faça login novamente.', 401);
        }

        $de = $inicio . ' 00:00:00';
        $ate = date('Y-m-d', strtotime($fim . ' +1 day')) . ' 00:00:00';
        $transacao = new Transacao($conexao);
        $totais = $transacao->somarPorTipo($conta['id_conta'], $de, $ate);
        $lista = $transacao->listar($conta['id_conta'], $de, $ate, $tipo);
        $saldoAntes = $transacao->saldoAntes($conta['id_conta'], $de);

        Resposta::enviar([
            'ok' => true,
            'depositos' => $totais['DEPOSITO'],
            'saques' => $totais['SAQUE'],
            'saldo_atual' => $conta['saldo'],
            'saldo_inicio' => $saldoAntes === null ? 0.0 : $saldoAntes,
            'movimentacoes' => Transacao::formatar($lista),
        ]);
    }
}
