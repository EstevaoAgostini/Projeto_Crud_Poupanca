<?php

class AuthController
{
    public function cadastrar(): void
    {
        Resposta::exigirMetodo('POST');
        $dados = Resposta::entrada();

        $nome = trim((string) Validacao::pegar($dados, 'nome', ''));
        $email = strtolower(trim((string) Validacao::pegar($dados, 'email', '')));
        $cpf = preg_replace('/\D/', '', (string) Validacao::pegar($dados, 'cpf', ''));
        $senha = (string) Validacao::pegar($dados, 'senha', '');
        $confirmar = (string) Validacao::pegar($dados, 'confirmar', '');

        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 100) Resposta::erro('Informe seu nome completo.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) Resposta::erro('Informe um e-mail válido.');
        if (!Validacao::cpfValido($cpf)) Resposta::erro('Informe um CPF válido.');
        if (strlen($senha) < 8) Resposta::erro('A senha precisa ter pelo menos 8 caracteres.');
        if ($senha !== $confirmar) Resposta::erro('As senhas não conferem.');

        $conexao = Database::conectar();
        $usuario = new Usuario($conexao);
        $cpfFormatado = Validacao::formatarCpf($cpf);

        if ($usuario->buscarPorEmailOuCpf($email, $cpfFormatado)) {
            Resposta::erro('Este e-mail ou CPF já está cadastrado.', 409);
        }

        Database::iniciarTransacao($conexao);
        try {
            $idUsuario = $usuario->cadastrar($nome, $email, $cpfFormatado, Senha::hash($senha));
            (new ContaPoupanca($conexao))->criar($idUsuario);
            Database::confirmarTransacao($conexao);
        } catch (Exception $e) {
            Database::desfazerTransacao($conexao);
            if ((int) $e->getCode() === 1062) {
                Resposta::erro('E-mail ou CPF já cadastrado.', 409);
            }
            throw $e;
        }

        Resposta::enviar(['ok' => true, 'mensagem' => 'Conta criada com sucesso!'], 201);
    }

    public function login(): void
    {
        Resposta::exigirMetodo('POST');
        $dados = Resposta::entrada();
        $email = strtolower(trim((string) Validacao::pegar($dados, 'email', '')));
        $senha = (string) Validacao::pegar($dados, 'senha', '');

        $conexao = Database::conectar();
        $usuario = new Usuario($conexao);
        $dadosUsuario = $usuario->buscarPorEmail($email);

        if (!$dadosUsuario || !Senha::verificar($senha, $dadosUsuario['senha_hash'])) {
            Resposta::erro('E-mail ou senha inválidos.', 401);
        }

        $idUsuario = (int) $dadosUsuario['id_usuario'];
        Sessao::criar($idUsuario);
        $usuario->registrarAcesso($idUsuario, Validacao::pegar($_SERVER, 'REMOTE_ADDR', '0.0.0.0'));

        Resposta::enviar(['ok' => true]);
    }

    public function logout(): void
    {
        Sessao::encerrar();
        Resposta::enviar(['ok' => true]);
    }
}
