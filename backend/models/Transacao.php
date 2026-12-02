<?php

class Transacao
{
    private $conexao;

    public function __construct(mysqli $conexao)
    {
        $this->conexao = $conexao;
    }

    public function movimentar($idUsuario, $tipo, $centavos)
    {
        Database::iniciarTransacao($this->conexao);
        try {
            $linhas = Database::consultar(
                $this->conexao,
                'SELECT id_conta, saldo FROM conta_poupanca WHERE id_usuario = ? FOR UPDATE',
                'i',
                [$idUsuario]
            );
            if (!$linhas) throw new Exception('Conta não encontrada.', 422);

            $idConta = (int) $linhas[0]['id_conta'];
            $atual = (int) round(((float) $linhas[0]['saldo']) * 100);
            $novo = $tipo === 'DEPOSITO' ? $atual + $centavos : $atual - $centavos;

            if ($novo < 0) throw new Exception('Saldo insuficiente para este saque.', 422);
            if ($novo > 999999999999) throw new Exception('Limite de saldo da conta excedido.', 422);

            $saldoNovo = number_format($novo / 100, 2, '.', '');
            $valor = number_format($centavos / 100, 2, '.', '');

            Database::consultar($this->conexao, 'UPDATE conta_poupanca SET saldo = ? WHERE id_conta = ?', 'si', [$saldoNovo, $idConta]);
            Database::consultar(
                $this->conexao,
                'INSERT INTO transacao (id_conta, tipo, valor, saldo_apos_transacao) VALUES (?, ?, ?, ?)',
                'isss',
                [$idConta, $tipo, $valor, $saldoNovo]
            );

            Database::confirmarTransacao($this->conexao);
            return $novo / 100;
        } catch (Exception $e) {
            Database::desfazerTransacao($this->conexao);
            if ($e->getCode() === 422) Resposta::erro($e->getMessage(), 422);
            throw $e;
        }
    }

    public function somarPorTipo($idConta, $de = null, $ate = null)
    {
        $soma = ['DEPOSITO' => 0.0, 'SAQUE' => 0.0];
        $sql = 'SELECT tipo, SUM(valor) AS total FROM transacao WHERE id_conta = ?';
        $tipos = 'i';
        $params = [$idConta];

        if ($de !== null && $ate !== null) {
            $sql .= ' AND data_hora >= ? AND data_hora < ?';
            $tipos .= 'ss';
            $params[] = $de;
            $params[] = $ate;
        }

        $sql .= ' GROUP BY tipo';
        $linhas = Database::consultar(
            $this->conexao,
            $sql,
            $tipos,
            $params
        );
        foreach ($linhas as $linha) $soma[$linha['tipo']] = (float) $linha['total'];
        return $soma;
    }

    public function ultimas($idConta, $limite = 5)
    {
        return Database::consultar(
            $this->conexao,
            'SELECT tipo, valor, saldo_apos_transacao, data_hora FROM transacao WHERE id_conta = ? ORDER BY data_hora DESC, id_transacao DESC LIMIT ' . (int) $limite,
            'i',
            [$idConta]
        );
    }

    public function listar($idConta, $de = null, $ate = null, $tipo = '')
    {
        if ($de === null && $ate === null && $tipo === '') {
            return Database::consultar(
                $this->conexao,
                'SELECT tipo, valor, saldo_apos_transacao, data_hora FROM transacao WHERE id_conta = ? ORDER BY data_hora DESC, id_transacao DESC',
                'i',
                [$idConta]
            );
        }

        $sql = 'SELECT tipo, valor, saldo_apos_transacao, data_hora FROM transacao WHERE id_conta = ?';
        $tipos = 'i';
        $params = [$idConta];

        if ($de !== null && $ate !== null) {
            $sql .= ' AND data_hora >= ? AND data_hora < ?';
            $tipos .= 'ss';
            $params[] = $de;
            $params[] = $ate;
        }

        if ($tipo !== '') {
            $sql .= ' AND tipo = ?';
            $tipos .= 's';
            $params[] = $tipo;
        }

        $sql .= ' ORDER BY data_hora DESC, id_transacao DESC';
        return Database::consultar($this->conexao, $sql, $tipos, $params);
    }

    public static function formatar(array $linhas)
    {
        $saida = [];
        foreach ($linhas as $transacao) {
            $saida[] = [
                'tipo' => $transacao['tipo'],
                'valor' => (float) $transacao['valor'],
                'saldo_apos' => (float) $transacao['saldo_apos_transacao'],
                'data_hora' => $transacao['data_hora'],
            ];
        }
        return $saida;
    }
}
