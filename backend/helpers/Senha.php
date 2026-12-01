<?php

class Senha
{
    public static function hash(string $senha): string
    {
        if (function_exists('password_hash')) {
            return password_hash($senha, PASSWORD_DEFAULT);
        }
        $sal = substr(strtr(base64_encode(openssl_random_pseudo_bytes(16)), '+', '.'), 0, 22);
        return crypt($senha, '$2y$10$' . $sal);
    }

    public static function verificar(string $senha, string $hash): bool
    {
        return function_exists('password_verify')
            ? password_verify($senha, $hash)
            : crypt($senha, $hash) === $hash;
    }
}
