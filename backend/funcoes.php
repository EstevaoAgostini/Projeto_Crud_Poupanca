<?php
// Funções compartilhadas por todos os arquivos do backend.
// Todas as respostas são JSON, consumidas pelo JavaScript do frontend.

date_default_timezone_set('America/Sao_Paulo');
define('MODO_DEBUG', true); // coloque false na versão final

session_start();
header('Content-Type: application/json; charset=utf-8');

class RegraException extends Exception {}

function responder($dados, $codigo = 200)
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function erro($mensagem, $codigo = 400)
{
    responder(['ok' => false, 'erro' => $mensagem], $codigo);
}

// qualquer erro inesperado (ex.: banco fora do ar) vira JSON, não página em branco
set_exception_handler(function ($e) {
    $resp = ['ok' => false, 'erro' => 'Erro interno no servidor.'];
    if (MODO_DEBUG) {
        $resp['detalhe'] = $e->getMessage();
    }
    responder($resp, 500);
});

function exigir_metodo($metodo)
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        erro('Método não permitido.', 405);
    }
}

// equivalente ao operador ?? (que só existe a partir do PHP 7)
function pegar($lista, $chave, $padrao = '')
{
    return isset($lista[$chave]) ? $lista[$chave] : $padrao;
}

function entrada()
{
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : [];
}

function exigir_login()
{
    if (empty($_SESSION['id_usuario'])) {
        erro('Sessão expirada. Faça login novamente.', 401);
    }
    return (int) $_SESSION['id_usuario'];
}

function conectar()
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/conexao.php';
    return $conexao;
}

// Executa uma consulta preparada (evita SQL Injection) e devolve as linhas.
function consultar($c, $sql, $tipos = '', $params = [])
{
    $st = $c->prepare($sql);
    if ($tipos !== '') {
        $args = [$tipos];
        foreach ($params as $i => $valor) {
            $args[] = &$params[$i]; // bind_param exige referências
        }
        call_user_func_array([$st, 'bind_param'], $args);
    }
    $st->execute();
    $res = $st->get_result();
    $linhas = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $linhas;
}

// ---------- senha (password_hash/password_verify só existem a partir do PHP 5.5) ----------

function hash_senha($senha)
{
    if (function_exists('password_hash')) {
        return password_hash($senha, PASSWORD_DEFAULT);
    }
    // bcrypt via crypt(): mesmo formato ($2y$10$...) do password_hash
    $sal = substr(strtr(base64_encode(openssl_random_pseudo_bytes(16)), '+', '.'), 0, 22);
    return crypt($senha, '$2y$10$' . $sal);
}

function verificar_senha($senha, $hash)
{
    if (function_exists('password_verify')) {
        return password_verify($senha, $hash);
    }
    $calculado = crypt($senha, $hash);
    if (strlen($calculado) !== strlen($hash) || strlen($hash) < 13) {
        return false;
    }
    $dif = 0; // comparação sem "atalho", para não vazar informação pelo tempo
    for ($i = 0; $i < strlen($hash); $i++) {
        $dif |= ord($calculado[$i]) ^ ord($hash[$i]);
    }
    return $dif === 0;
}

// ---------- transações (mysqli::begin_transaction só existe a partir do PHP 5.5) ----------

function iniciar_transacao($c)
{
    $c->autocommit(false);
}
function confirmar_transacao($c)
{
    $c->commit();
    $c->autocommit(true);
}
function desfazer_transacao($c)
{
    $c->rollback();
    $c->autocommit(true);
}

// ---------- validações ----------

function cpf_valido($cpf)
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

function formatar_cpf($n)
{
    return substr($n, 0, 3) . '.' . substr($n, 3, 3) . '.' . substr($n, 6, 3) . '-' . substr($n, 9, 2);
}

// número da conta = id com 8 dígitos + dígito verificador (ex.: 00018472-3)
function gerar_numero_conta($idUsuario)
{
    $base = str_pad((string) $idUsuario, 8, '0', STR_PAD_LEFT);
    return $base . '-' . (array_sum(str_split($base)) % 10);
}

// converte o valor recebido para centavos (inteiro), evitando erros de float
function ler_valor($v)
{
    if (is_string($v)) {
        $v = str_replace(',', '.', trim($v));
    }
    if (!is_numeric($v)) {
        erro('Informe um valor válido.');
    }
    $centavos = (int) round(((float) $v) * 100);
    if ($centavos <= 0) {
        erro('Use um valor maior que zero.');
    }
    if ($centavos > 100000000) {
        erro('O valor máximo por operação é R$ 1.000.000,00.');
    }
    return $centavos;
}

function validar_data($texto)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $texto);
    if (!$d || $d->format('Y-m-d') !== $texto) {
        erro('Data inválida.');
    }
    return $texto;
}

// ---------- dados da conta ----------

function carregar_conta($c, $idUsuario)
{
    $l = consultar(
        $c,
        'SELECT u.nome, c.id_conta, c.numero_conta, c.saldo FROM usuario u JOIN conta_poupanca c ON c.id_usuario = u.id_usuario WHERE u.id_usuario = ?',
        'i',
        [$idUsuario]
    );
    if (!$l) {
        $_SESSION = [];
        erro('Sessão inválida. Faça login novamente.', 401);
    }
    $l[0]['id_conta'] = (int) $l[0]['id_conta'];
    $l[0]['saldo'] = (float) $l[0]['saldo'];
    return $l[0];
}

function formatar_transacoes($linhas)
{
    $saida = [];
    foreach ($linhas as $t) {
        $saida[] = [
            'tipo'      => $t['tipo'],
            'valor'     => (float) $t['valor'],
            'saldo_apos' => (float) $t['saldo_apos_transacao'],
            'data_hora' => $t['data_hora'],
        ];
    }
    return $saida;
}

// soma de depósitos e saques em um período [de, ate)
function somar_por_tipo($c, $idConta, $de, $ate)
{
    $soma = ['DEPOSITO' => 0.0, 'SAQUE' => 0.0];
    $l = consultar(
        $c,
        'SELECT tipo, SUM(valor) AS total FROM transacao WHERE id_conta = ? AND data_hora >= ? AND data_hora < ? GROUP BY tipo',
        'iss',
        [$idConta, $de, $ate]
    );
    foreach ($l as $linha) {
        $soma[$linha['tipo']] = (float) $linha['total'];
    }
    return $soma;
}

// Depósito/saque: tudo dentro de uma transação do banco.
// FOR UPDATE trava a linha da conta, então dois saques simultâneos não geram saldo negativo.
function movimentar($c, $idUsuario, $tipo, $centavos)
{
    iniciar_transacao($c);
    try {
        $l = consultar(
            $c,
            'SELECT id_conta, saldo FROM conta_poupanca WHERE id_usuario = ? FOR UPDATE',
            'i',
            [$idUsuario]
        );
        if (!$l) {
            throw new RegraException('Conta não encontrada.');
        }
        $idConta = (int) $l[0]['id_conta'];
        $atual = (int) round(((float) $l[0]['saldo']) * 100);
        $novo = ($tipo === 'DEPOSITO') ? $atual + $centavos : $atual - $centavos;

        if ($novo < 0) {
            throw new RegraException('Saldo insuficiente para este saque.');
        }
        if ($novo > 999999999999) {
            throw new RegraException('Limite de saldo da conta excedido.');
        }

        $saldoNovo = number_format($novo / 100, 2, '.', '');
        $valor = number_format($centavos / 100, 2, '.', '');

        consultar(
            $c,
            'UPDATE conta_poupanca SET saldo = ? WHERE id_conta = ?',
            'si',
            [$saldoNovo, $idConta]
        );
        consultar(
            $c,
            'INSERT INTO transacao (id_conta, tipo, valor, saldo_apos_transacao) VALUES (?, ?, ?, ?)',
            'isss',
            [$idConta, $tipo, $valor, $saldoNovo]
        );

        confirmar_transacao($c);
        return $novo / 100;
    } catch (RegraException $e) {
        desfazer_transacao($c);
        erro($e->getMessage(), 422);
    } catch (Exception $e) {
        desfazer_transacao($c);
        throw $e;
    }
}
