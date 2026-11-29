<?php
require __DIR__ . '/funcoes.php';
exigir_metodo('GET');
$idUsuario = exigir_login();

$l = consultar(conectar(),
    'SELECT u.nome, u.email, u.cpf, u.criado_em, c.numero_conta
       FROM usuario u JOIN conta_poupanca c ON c.id_usuario = u.id_usuario
      WHERE u.id_usuario = ?', 'i', [$idUsuario]);
if (!$l) erro('Sessão inválida. Faça login novamente.', 401);

responder(['ok' => true, 'perfil' => $l[0]]);
