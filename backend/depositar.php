<?php
require __DIR__ . '/funcoes.php';
exigir_metodo('POST');
$idUsuario = exigir_login();

$d = entrada();
$centavos = ler_valor(pegar($d, 'valor', null));

$saldo = movimentar(conectar(), $idUsuario, 'DEPOSITO', $centavos);
responder(['ok' => true, 'saldo' => $saldo]);
