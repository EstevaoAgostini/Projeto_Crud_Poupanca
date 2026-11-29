<?php
$servidor = "localhost";
$usuario = "root";
$senha = "usbw";
$banco = "poupanca";

// No USBWebserver o MySQL costuma rodar na porta 3307.
// Se a conexão falhar, use: mysqli_connect($servidor, $usuario, $senha, $banco, 3307)
$conexao = mysqli_connect($servidor, $usuario, $senha, $banco);

if (!$conexao) {
    die("Falha na conexão: " . mysqli_connect_error());
}

mysqli_set_charset($conexao, "utf8");
?>
