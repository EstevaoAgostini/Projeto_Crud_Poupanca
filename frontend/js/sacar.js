(async () => {
  const usuario = await iniciarPagina();
  const saldo = usuario.saldo;
  let centavos = 0;

  el('saldo').textContent = moeda(saldo);
  el('conta-info').textContent = 'Conta ' + usuario.numero_conta;

  campoDinheiro(el('valor'), (c) => {
    centavos = c;
    const valor = c / 100;
    const insuficiente = valor > saldo;

    el('previa-valor').textContent = moeda(valor);
    el('previa-saldo').textContent = insuficiente ? 'Revise o valor para continuar.' : moeda(saldo - valor);
    el('btn-confirmar').disabled = c <= 0 || insuficiente;

    if (insuficiente) {
      mostrarAlerta('alerta', `Saldo insuficiente. Digite um valor de até ${moeda(saldo)} para continuar.`);
    } else {
      esconderAlerta('alerta');
    }
  });

  el('form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (centavos <= 0) return mostrarAlerta('alerta', 'Use um valor maior que zero.');

    el('btn-confirmar').disabled = true;
    try {
      await chamar('sacar.php', { metodo: 'POST', corpo: { valor: centavos / 100 } });
      location.href = 'painel.html';
    } catch (erro) {
      mostrarAlerta('alerta', erro.message);
      el('btn-confirmar').disabled = false;
    }
  });
})();
