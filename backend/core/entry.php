<?php

require_once __DIR__ . '/bootstrap.php';

$arquivo = basename($_SERVER['SCRIPT_FILENAME']);

switch ($arquivo) {
    case 'cadastro.php':
        (new AuthController())->cadastrar();
        break;

    case 'login.php':
        (new AuthController())->login();
        break;

    case 'logout.php':
        (new AuthController())->logout();
        break;

    case 'painel.php':
        (new ContaController())->painel();
        break;

    case 'perfil.php':
        (new ContaController())->perfil();
        break;

    case 'sessao.php':
        (new ContaController())->sessao();
        break;

    case 'depositar.php':
        (new DepositoSaqueController())->depositar();
        break;

    case 'sacar.php':
        (new DepositoSaqueController())->sacar();
        break;

    case 'extrato.php':
        (new ExtratoController())->listar();
        break;

    default:
        Resposta::erro('Endpoint não encontrado.', 404);
}
