<?php
require __DIR__ . '/funcoes.php';
exigir_metodo('POST');

$d = entrada();
$nome      = trim((string) ($d['nome'] ?? ''));
$email     = strtolower(trim((string) ($d['email'] ?? '')));
$cpf       = preg_replace('/\D/', '', (string) ($d['cpf'] ?? ''));
$senha     = (string) ($d['senha'] ?? '');
$confirmar = (string) ($d['confirmar'] ?? '');

if (mb_strlen($nome) < 3 || mb_strlen($nome) > 100) erro('Informe seu nome completo.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) erro('Informe um e-mail válido.');
if (!cpf_valido($cpf)) erro('Informe um CPF válido.');
if (strlen($senha) < 8) erro('A senha precisa ter pelo menos 8 caracteres.');
if ($senha !== $confirmar) erro('As senhas não conferem.');

$conexao = conectar();
$cpfFormatado = formatar_cpf($cpf);

if (consultar($conexao, 'SELECT 1 FROM usuario WHERE email = ?', 's', [$email])) {
    erro('Este e-mail já está cadastrado.', 409);
}
if (consultar($conexao, 'SELECT 1 FROM usuario WHERE cpf = ?', 's', [$cpfFormatado])) {
    erro('Este CPF já está cadastrado.', 409);
}

$conexao->begin_transaction();
try {
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    consultar($conexao,
        'INSERT INTO usuario (nome, email, cpf, senha_hash) VALUES (?, ?, ?, ?)',
        'ssss', [$nome, $email, $cpfFormatado, $hash]);
    $idUsuario = $conexao->insert_id;

    consultar($conexao,
        'INSERT INTO conta_poupanca (id_usuario, numero_conta) VALUES (?, ?)',
        'is', [$idUsuario, gerar_numero_conta($idUsuario)]);

    $conexao->commit();
} catch (Throwable $e) {
    $conexao->rollback();
    if ((int) $e->getCode() === 1062) {
        erro('E-mail ou CPF já cadastrado.', 409);
    }
    throw $e;
}

responder(['ok' => true, 'mensagem' => 'Conta criada com sucesso!'], 201);
