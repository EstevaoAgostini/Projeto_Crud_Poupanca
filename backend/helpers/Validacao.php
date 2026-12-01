<?php

class Validacao
{
    public static function pegar($lista, string $chave, $padrao = '')
    {
        return isset($lista[$chave]) ? $lista[$chave] : $padrao;
    }

    public static function cpfValido(string $cpf): bool
    {
        $n = preg_replace('/\D/', '', $cpf);
        if (strlen($n) !== 11 || preg_match('/^(\d)\1{10}$/', $n)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int) $n[$i] * (($t + 1) - $i);
            }
            if ((int) $n[$t] !== ((10 * $soma) % 11) % 10) {
                return false;
            }
        }
        return true;
    }

    public static function formatarCpf(string $cpf): string
    {
        return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }

    public static function gerarNumeroConta(int $idUsuario): string
    {
        $base = str_pad((string) $idUsuario, 8, '0', STR_PAD_LEFT);
        return $base . '-' . (array_sum(str_split($base)) % 10);
    }

    public static function lerValor($valor): int
    {
        if (is_string($valor)) {
            $valor = str_replace(',', '.', trim($valor));
        }
        if (!is_numeric($valor)) {
            Resposta::erro('Informe um valor válido.');
        }

        $centavos = (int) round(((float) $valor) * 100);
        if ($centavos <= 0) {
            Resposta::erro('Use um valor maior que zero.');
        }
        if ($centavos > 100000000) {
            Resposta::erro('O valor máximo por operação é R$ 1.000.000,00.');
        }
        return $centavos;
    }

    public static function validarData(string $texto): string
    {
        $data = DateTime::createFromFormat('Y-m-d', $texto);
        if (!$data || $data->format('Y-m-d') !== $texto) {
            Resposta::erro('Data inválida.');
        }
        return $texto;
    }
}
