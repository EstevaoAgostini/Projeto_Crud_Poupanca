(async () => {
  await iniciarPagina();

  const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const hoje = new Date();
  el('inicio').value = iso(new Date(hoje.getFullYear(), hoje.getMonth(), 1));
  el('fim').value = iso(hoje);

  async function carregar() {
    esconderAlerta('alerta');
    const inicio = el('inicio').value;
    const fim = el('fim').value;
    try {
      const d = await chamar('extrato.php', { consulta: { tipo: el('tipo').value, inicio, fim } });

      el('total-dep').textContent = moeda(d.depositos);
      el('total-saq').textContent = moeda(d.saques);
      el('saldo-atual').textContent = moeda(d.saldo_atual);
      el('periodo').textContent = `${dataBR(inicio)} a ${dataBR(fim)}`;
      el('saldo-inicio').textContent = 'Saldo no início do período: ' + moeda(d.saldo_inicio);

      const n = d.movimentacoes.length;
      el('contagem').textContent = n === 1 ? '1 movimentação no período' : `${n} movimentações no período`;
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
