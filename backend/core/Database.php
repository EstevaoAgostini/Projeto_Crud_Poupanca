<?php

class Database
{
    public static function conectar(): mysqli
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $config = require __DIR__ . '/../config/database.php';
        $conexao = mysqli_connect(
            $config['servidor'],
            $config['usuario'],
            $config['senha'],
            $config['banco']
        );
        mysqli_set_charset($conexao, $config['charset']);

        return $conexao;
    }

    public static function consultar(mysqli $conexao, string $sql, string $tipos = '', array $params = []): array
    {
        $stmt = $conexao->prepare($sql);

        if ($tipos !== '') {
            $args = [$tipos];
            foreach ($params as $indice => &$valor) {
                $args[] = &$valor;
            }
            call_user_func_array([$stmt, 'bind_param'], $args);
        }

        $stmt->execute();
        $resultado = $stmt->get_result();
        $linhas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        return $linhas;
    }

    public static function iniciarTransacao(mysqli $conexao): void
    {
        $conexao->autocommit(false);
    }

    public static function confirmarTransacao(mysqli $conexao): void
    {
        $conexao->commit();
        $conexao->autocommit(true);
    }

    public static function desfazerTransacao(mysqli $conexao): void
    {
        $conexao->rollback();
        $conexao->autocommit(true);
    }
}
