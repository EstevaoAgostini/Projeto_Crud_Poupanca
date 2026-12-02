<?php

class Sessao
{
    public static function exigirLogin()
    {
        if (empty($_SESSION['id_usuario'])) {
            Resposta::erro('Sessão expirada. Faça login novamente.', 401);
        }
        return (int) $_SESSION['id_usuario'];
    }

    public static function criar($idUsuario)
    {
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = $idUsuario;
    }

    public static function encerrar()
    {
        $_SESSION = [];
        session_destroy();
    }
}
