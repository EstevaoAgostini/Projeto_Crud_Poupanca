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

    public static function validarData($texto)
    {
        $data = DateTime::createFromFormat('Y-m-d', $texto);
        if (!$data || $data->format('Y-m-d') !== $texto) {
            Resposta::erro('Data inválida.');
        }
        return $texto;
    }
}
