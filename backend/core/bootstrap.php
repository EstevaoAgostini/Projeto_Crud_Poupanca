<?php

date_default_timezone_set('America/Sao_Paulo');
define('MODO_DEBUG', true);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../helpers/Resposta.php';
require_once __DIR__ . '/../helpers/Sessao.php';
require_once __DIR__ . '/../helpers/Validacao.php';
require_once __DIR__ . '/../helpers/Senha.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/ContaPoupanca.php';
require_once __DIR__ . '/../models/Transacao.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/ContaController.php';
require_once __DIR__ . '/../controllers/DepositoSaqueController.php';
require_once __DIR__ . '/../controllers/ExtratoController.php';

set_exception_handler(function (Throwable $e) {
    $resp = ['ok' => false, 'erro' => 'Erro interno no servidor.'];
    if (MODO_DEBUG) {
        $resp['detalhe'] = $e->getMessage();
    }
    Resposta::enviar($resp, 500);
});
