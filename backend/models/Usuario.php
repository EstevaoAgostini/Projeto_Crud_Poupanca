<?php

class Usuario
{
    private mysqli $conexao;

    public function __construct(mysqli $conexao)
    {
        $this->conexao = $conexao;
    }

    public function buscarPorEmail(string $email): ?array
    {
        $linhas = Database::consultar($this->conexao, 'SELECT id_usuario, senha_hash FROM usuario WHERE email = ?', 's', [$email]);
        return $linhas ? $linhas[0] : null;
    }

    public function buscarPorEmailOuCpf(string $email, string $cpfFormatado): bool
    {
        $porEmail = Database::consultar($this->conexao, 'SELECT 1 FROM usuario WHERE email = ?', 's', [$email]);
        if ($porEmail) return true;

        $porCpf = Database::consultar($this->conexao, 'SELECT 1 FROM usuario WHERE cpf = ?', 's', [$cpfFormatado]);
        return (bool) $porCpf;
    }

    public function cadastrar(string $nome, string $email, string $cpfFormatado, string $senhaHash): int
    {
        Database::consultar(
            $this->conexao,
            'INSERT INTO usuario (nome, email, cpf, senha_hash) VALUES (?, ?, ?, ?)',
            'ssss',
            [$nome, $email, $cpfFormatado, $senhaHash]
        );
        return (int) $this->conexao->insert_id;
    }

    public function perfil(int $idUsuario): ?array
    {
        $linhas = Database::consultar(
            $this->conexao,
            'SELECT u.nome, u.email, u.cpf, u.criado_em, c.numero_conta FROM usuario u JOIN conta_poupanca c ON c.id_usuario = u.id_usuario WHERE u.id_usuario = ?',
            'i',
            [$idUsuario]
        );
        return $linhas ? $linhas[0] : null;
    }

    public function registrarAcesso(int $idUsuario, string $ip): void
    {
        Database::consultar(
            $this->conexao,
            'INSERT INTO log_acesso (id_usuario, ip) VALUES (?, ?)',
            'is',
            [$idUsuario, $ip]
        );
    }
}
