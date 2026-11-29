<?php
require __DIR__ . '/funcoes.php';
exigir_metodo('POST');

$d = entrada();
$email = strtolower(trim((string) (pegar($d, 'email', ''))));
$senha = (string) (pegar($d, 'senha', ''));

$conexao = conectar();
$l = consultar($conexao,
    'SELECT id_usuario, senha_hash FROM usuario WHERE email = ?', 's', [$email]);

if (!$l || !verificar_senha($senha, $l[0]['senha_hash'])) {
    erro('E-mail ou senha inválidos.', 401);
}

$idUsuario = (int) $l[0]['id_usuario'];
session_regenerate_id(true);
$_SESSION['id_usuario'] = $idUsuario;

// registra o acesso na tabela log_acesso
consultar($conexao, 'INSERT INTO log_acesso (id_usuario, ip) VALUES (?, ?)',
    'is', [$idUsuario, pegar($_SERVER, 'REMOTE_ADDR', '0.0.0.0')]);

responder(['ok' => true]);
