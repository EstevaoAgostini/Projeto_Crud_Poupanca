(async () => {
  await iniciarPagina();

  async function carregar() {
    esconderAlerta('alerta');
    try {
      const d = await chamar('extrato.php', { consulta: { tipo: el('tipo').value } });

      el('total-dep').textContent = moeda(d.depositos);
      el('total-saq').textContent = moeda(d.saques);
      el('saldo-atual').textContent = moeda(d.saldo_atual);

      const n = d.movimentacoes.length;
      el('contagem').textContent = n === 1 ? '1 movimentação' : `${n} movimentações`;
      el('corpo-tabela').innerHTML = linhasTabela(d.movimentacoes);
      el('tabela-wrap').hidden = n === 0;
      el('vazio').hidden = n !== 0;
    } catch (erro) {
      mostrarAlerta('alerta', erro.message);
    }
  }

  el('filtros').addEventListener('submit', (e) => { e.preventDefault(); carregar(); });
  carregar();
})();
