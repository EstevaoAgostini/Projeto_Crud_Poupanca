(async () => {
  const usuario = await iniciarPagina();
  let saldo = usuario.saldo;
  let centavos = 0;

  el('saldo').textContent = moeda(saldo);
  el('conta-info').textContent = 'Conta ' + usuario.numero_conta;

  campoDinheiro(el('valor'), (c) => {
    centavos = c;
    el('previa-valor').textContent = '+ ' + moeda(c / 100);
    el('previa-saldo').textContent = moeda(saldo + c / 100);
    el('btn-confirmar').disabled = c <= 0;
    esconderAlerta('alerta');
  });

  el('form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (centavos <= 0) return mostrarAlerta('alerta', 'Use um valor maior que zero.');

    el('btn-confirmar').disabled = true;
    try {
      await chamar('depositar.php', { metodo: 'POST', corpo: { valor: centavos / 100 } });
      location.href = 'painel.html';
    } catch (erro) {
      mostrarAlerta('alerta', erro.message);
      el('btn-confirmar').disabled = false;
    }
  });
})();
