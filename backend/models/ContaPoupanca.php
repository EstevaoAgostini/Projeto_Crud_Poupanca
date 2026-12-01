<?php

class ContaPoupanca
{
    private mysqli $conexao;

    public function __construct(mysqli $conexao)
    {
        $this->conexao = $conexao;
    }

    public function criar(int $idUsuario): void
    {
        Database::consultar(
            $this->conexao,
            'INSERT INTO conta_poupanca (id_usuario, numero_conta) VALUES (?, ?)',
            'is',
            [$idUsuario, Validacao::gerarNumeroConta($idUsuario)]
        );
    }

    public function carregar(int $idUsuario): ?array
    {
        $linhas = Database::consultar(
            $this->conexao,
            'SELECT u.nome, c.id_conta, c.numero_conta, c.saldo FROM usuario u JOIN conta_poupanca c ON c.id_usuario = u.id_usuario WHERE u.id_usuario = ?',
            'i',
            [$idUsuario]
        );
        if (!$linhas) return null;

        $linhas[0]['id_conta'] = (int) $linhas[0]['id_conta'];
        $linhas[0]['saldo'] = (float) $linhas[0]['saldo'];
        return $linhas[0];
    }
}
