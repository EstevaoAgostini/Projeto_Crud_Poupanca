<?php

class Sessao
{
    public static function exigirLogin(): int
    {
        if (empty($_SESSION['id_usuario'])) {
            Resposta::erro('Sessão expirada. Faça login novamente.', 401);
        }
        return (int) $_SESSION['id_usuario'];
    }

    public static function criar(int $idUsuario): void
    {
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = $idUsuario;
    }

    public static function encerrar(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
