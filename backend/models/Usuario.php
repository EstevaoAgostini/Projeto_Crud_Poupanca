<?php

class Usuario
{
    private $conexao;

    public function __construct(mysqli $conexao)
    {
        $this->conexao = $conexao;
    }

    public function buscarPorEmail($email)
    {
        $linhas = Database::consultar($this->conexao, 'SELECT id_usuario, senha_hash FROM usuario WHERE email = ?', 's', [$email]);
        return $linhas ? $linhas[0] : null;
    }

    public function buscarPorEmailOuCpf($email, $cpfFormatado)
    {
        $porEmail = Database::consultar($this->conexao, 'SELECT 1 FROM usuario WHERE email = ?', 's', [$email]);
        if ($porEmail) return true;

        $porCpf = Database::consultar($this->conexao, 'SELECT 1 FROM usuario WHERE cpf = ?', 's', [$cpfFormatado]);
        return (bool) $porCpf;
    }

    public function cadastrar($nome, $email, $cpfFormatado, $senhaHash)
    {
        Database::consultar(
            $this->conexao,
            'INSERT INTO usuario (nome, email, cpf, senha_hash) VALUES (?, ?, ?, ?)',
            'ssss',
            [$nome, $email, $cpfFormatado, $senhaHash]
        );
        return (int) $this->conexao->insert_id;
    }

    public function perfil($idUsuario)
    {
        $linhas = Database::consultar(
            $this->conexao,
            'SELECT u.nome, u.email, u.cpf, u.criado_em, c.numero_conta FROM usuario u JOIN conta_poupanca c ON c.id_usuario = u.id_usuario WHERE u.id_usuario = ?',
            'i',
            [$idUsuario]
        );
        return $linhas ? $linhas[0] : null;
    }

    public function atualizarNome($idUsuario, $nome)
    {
        $stmt = $this->conexao->prepare('UPDATE usuario SET nome = ? WHERE id_usuario = ?');
        $stmt->bind_param('si', $nome, $idUsuario);
        $stmt->execute();
        $stmt->close();

        $perfil = $this->perfil($idUsuario);
        return $perfil && $perfil['nome'] === $nome;
    }

    public function excluir($idUsuario)
    {
        $stmt = $this->conexao->prepare('DELETE FROM usuario WHERE id_usuario = ?');
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $excluiu = $stmt->affected_rows === 1;
        $stmt->close();
        return $excluiu;
    }

    public function registrarAcesso($idUsuario, $ip)
    {
        Database::consultar(
            $this->conexao,
            'INSERT INTO log_acesso (id_usuario, ip) VALUES (?, ?)',
            'is',
            [$idUsuario, $ip]
        );
    }
}
