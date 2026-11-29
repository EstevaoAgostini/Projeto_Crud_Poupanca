<?php
require __DIR__ . '/funcoes.php';
exigir_metodo('POST');

$d = entrada();
$nome      = trim((string) (pegar($d, 'nome', '')));
$email     = strtolower(trim((string) (pegar($d, 'email', ''))));
$cpf       = preg_replace('/\D/', '', (string) (pegar($d, 'cpf', '')));
$senha     = (string) (pegar($d, 'senha', ''));
$confirmar = (string) (pegar($d, 'confirmar', ''));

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

iniciar_transacao($conexao);
try {
    $hash = hash_senha($senha);
    consultar(
        $conexao,
        'INSERT INTO usuario (nome, email, cpf, senha_hash) VALUES (?, ?, ?, ?)',
        'ssss',
        [$nome, $email, $cpfFormatado, $hash]
    );
    $idUsuario = $conexao->insert_id;

    consultar(
        $conexao,
        'INSERT INTO conta_poupanca (id_usuario, numero_conta) VALUES (?, ?)',
        'is',
        [$idUsuario, gerar_numero_conta($idUsuario)]
    );

    confirmar_transacao($conexao);
} catch (Exception $e) {
    desfazer_transacao($conexao);
    if ((int) $e->getCode() === 1062) {
        erro('E-mail ou CPF já cadastrado.', 409);
    }
    throw $e;
}

responder(['ok' => true, 'mensagem' => 'Conta criada com sucesso!'], 201);
