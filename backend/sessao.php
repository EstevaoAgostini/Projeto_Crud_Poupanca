<?php
// Confirma que há login ativo e devolve os dados do cabeçalho/saldo.
require __DIR__ . '/funcoes.php';
exigir_metodo('GET');
$idUsuario = exigir_login();

$conta = carregar_conta(conectar(), $idUsuario);
responder(['ok' => true, 'usuario' => [
    'nome'         => $conta['nome'],
    'numero_conta' => $conta['numero_conta'],
    'saldo'        => $conta['saldo'],
]]);
