<?php

class Resposta
{
    public static function enviar(array $dados, int $codigo = 200): void
    {
        http_response_code($codigo);
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function erro(string $mensagem, int $codigo = 400): void
    {
        self::enviar(['ok' => false, 'erro' => $mensagem], $codigo);
    }

    public static function exigirMetodo(string $metodo): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
            self::erro('Método não permitido.', 405);
        }
    }

    public static function entrada(): array
    {
        $json = json_decode(file_get_contents('php://input'), true);
        return is_array($json) ? $json : [];
    }
}
