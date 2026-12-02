<?php

class Resposta
{
    public static function enviar(array $dados, $codigo = 200)
    {
        http_response_code($codigo);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function erro($mensagem, $codigo = 400)
    {
        self::enviar(['ok' => false, 'erro' => $mensagem], $codigo);
    }

    public static function exigirMetodo($metodo)
    {
        if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
            self::erro('Método não permitido.', 405);
        }
    }

    public static function entrada()
    {
        $json = json_decode(file_get_contents('php://input'), true);
        return is_array($json) ? $json : [];
    }
}
