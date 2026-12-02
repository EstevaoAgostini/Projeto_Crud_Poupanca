<?php

class Validacao
{
    public static function pegar($lista, $chave, $padrao = '')
    {
        return isset($lista[$chave]) ? $lista[$chave] : $padrao;
    }

    public static function formatarCpf($cpf)
    {
        return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }

    public static function cpfValido($cpf)
    {
        $cpf = preg_replace('/\D/', '', (string) $cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        $soma = 0;
        for ($i = 0; $i < 9; $i++) {
            $soma += (int) $cpf[$i] * (10 - $i);
        }
        $resto = $soma % 11;
        $digito = $resto < 2 ? 0 : 11 - $resto;
        if ((int) $cpf[9] !== $digito) {
            return false;
        }

        $soma = 0;
        for ($i = 0; $i < 10; $i++) {
            $soma += (int) $cpf[$i] * (11 - $i);
        }
        $resto = $soma % 11;
        $digito = $resto < 2 ? 0 : 11 - $resto;

        return (int) $cpf[10] === $digito;
    }

    public static function gerarNumeroConta($idUsuario)
    {
        $base = str_pad((string) $idUsuario, 8, '0', STR_PAD_LEFT);
        return $base . '-' . (array_sum(str_split($base)) % 10);
    }

    public static function lerValor($valor)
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

}