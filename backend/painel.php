<?php
require __DIR__ . '/funcoes.php';
exigir_metodo('GET');
$idUsuario = exigir_login();

$c = conectar();
$conta = carregar_conta($c, $idUsuario);

$inicioMes = date('Y-m-01 00:00:00');
$proximoMes = date('Y-m-01 00:00:00', strtotime('first day of next month'));
$mes = somar_por_tipo($c, $conta['id_conta'], $inicioMes, $proximoMes);

$ultimas = consultar($c,
    'SELECT tipo, valor, saldo_apos_transacao, data_hora FROM transacao
      WHERE id_conta = ? ORDER BY data_hora DESC, id_transacao DESC LIMIT 5',
    'i', [$conta['id_conta']]);

responder([
    'ok'      => true,
    'saldo'   => $conta['saldo'],
    'mes'     => ['depositos' => $mes['DEPOSITO'], 'saques' => $mes['SAQUE'], 'referencia' => date('Y-m-d')],
    'ultimas' => formatar_transacoes($ultimas),
]);
