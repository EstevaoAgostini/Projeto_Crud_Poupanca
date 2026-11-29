(async () => {
  const usuario = await iniciarPagina();
  el('ola').textContent = 'Olá, ' + usuario.nome.split(' ')[0];
  el('conta-info').textContent = 'Conta poupança • ' + usuario.numero_conta;

  try {
    const d = await chamar('painel.php');
    el('saldo').textContent = moeda(d.saldo);
    el('mes-dep').textContent = moeda(d.mes.depositos);
    el('mes-saq').textContent = moeda(d.mes.saques);

    const [ano, mes] = d.mes.referencia.split('-');
    el('titulo-mes').textContent = `Neste mês • ${MESES_LONGOS[mes - 1]} de ${ano}`;

    if (d.ultimas.length) {
      el('corpo-tabela').innerHTML = linhasTabela(d.ultimas);
      el('tabela-wrap').hidden = false;
    } else {
      el('vazio').hidden = false;
    }
  } catch (erro) {
    mostrarAlerta('alerta', erro.message);
  }
})();
