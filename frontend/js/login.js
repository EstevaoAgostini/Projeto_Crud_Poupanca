el('form-login').addEventListener('submit', async (e) => {
  e.preventDefault();
  esconderAlerta('alerta');

  const email = el('email').value.trim();
  const senha = el('senha').value;
  if (!email || !senha) {
    mostrarAlerta('alerta', 'Preencha e-mail e senha.');
    return;
  }

  const botao = el('btn-entrar');
  botao.disabled = true;
  try {
    await chamar('login.php', { metodo: 'POST', corpo: { email, senha } });
    location.href = 'painel.html';
  } catch (erro) {
    mostrarAlerta('alerta', erro.message);
    botao.disabled = false;
  }
});

// se já estiver logado, vai direto para o painel
chamar('sessao.php').then(() => { location.href = 'painel.html'; }).catch(() => {});
