// mascara visual do CPF: 000.000.000-00
el('cpf').addEventListener('input', (e) => {
  e.target.value = e.target.value.replace(/\D/g, '').slice(0, 11)
    .replace(/(\d{3})(\d)/, '$1.$2')
    .replace(/(\d{3})(\d)/, '$1.$2')
    .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
});

el('form-cadastro').addEventListener('submit', async (e) => {
  e.preventDefault();
  esconderAlerta('alerta');

  const corpo = {
    nome: el('nome').value.trim(),
    email: el('email').value.trim(),
    cpf: el('cpf').value,
    senha: el('senha').value,
    confirmar: el('confirmar').value,
  };

  if (corpo.nome.length < 3) return mostrarAlerta('alerta', 'Informe seu nome completo.');
  if (!/^\S+@\S+\.\S+$/.test(corpo.email)) return mostrarAlerta('alerta', 'Informe um e-mail válido.');
  if (corpo.cpf.length !== 14) return mostrarAlerta('alerta', 'Informe o CPF completo.');
  if (corpo.senha.length < 8) return mostrarAlerta('alerta', 'A senha precisa ter pelo menos 8 caracteres.');
  if (corpo.senha !== corpo.confirmar) return mostrarAlerta('alerta', 'As senhas não conferem.');

  const botao = el('btn-criar');
  botao.disabled = true;
  try {
    await chamar('cadastro.php', { metodo: 'POST', corpo });
    mostrarAlerta('alerta', 'Conta criada! Redirecionando para o login...', 'ok');
    setTimeout(() => { location.href = 'index.html'; }, 1500);
  } catch (erro) {
    mostrarAlerta('alerta', erro.message);
    botao.disabled = false;
  }
});
