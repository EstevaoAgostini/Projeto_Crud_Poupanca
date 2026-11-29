<?php
require __DIR__ . '/funcoes.php';
exigir_metodo('GET');
$idUsuario = exigir_login();

$inicio = validar_data(pegar($_GET, 'inicio', date('Y-m-01')));
$fim    = validar_data(pegar($_GET, 'fim', date('Y-m-d')));
$tipo   = pegar($_GET, 'tipo', '');

if ($inicio > $fim) erro('A data inicial não pode ser maior que a data final.');
if ($tipo !== '' && !in_array($tipo, ['DEPOSITO', 'SAQUE'], true)) erro('Tipo de movimentação inválido.');

$de  = $inicio . ' 00:00:00';
$ate = date('Y-m-d', strtotime($fim . ' +1 day')) . ' 00:00:00';

$c = conectar();
$conta = carregar_conta($c, $idUsuario);
$idConta = $conta['id_conta'];

// lista (com ou sem filtro de tipo)
$sql = 'SELECT tipo, valor, saldo_apos_transacao, data_hora FROM transacao WHERE id_conta = ? AND data_hora >= ? AND data_hora < ?';
$tipos = 'iss';
$params = [$idConta, $de, $ate];
if ($tipo !== '') {
    $sql .= ' AND tipo = ?';
    $tipos .= 's';
    $params[] = $tipo;
}
$sql .= ' ORDER BY data_hora DESC, id_transacao DESC';
$lista = consultar($c, $sql, $tipos, $params);

// totais do período e saldo no começo dele
$totais = somar_por_tipo($c, $idConta, $de, $ate);
$antes = consultar(
    $c,
    'SELECT saldo_apos_transacao FROM transacao WHERE id_conta = ? AND data_hora < ? ORDER BY data_hora DESC, id_transacao DESC LIMIT 1',
    'is',
    [$idConta, $de]
);

responder([
    'ok'            => true,
    'depositos'     => $totais['DEPOSITO'],
    'saques'        => $totais['SAQUE'],
    'saldo_atual'   => $conta['saldo'],
    'saldo_inicio'  => $antes ? (float) $antes[0]['saldo_apos_transacao'] : 0.0,
    'movimentacoes' => formatar_transacoes($lista),
]);
