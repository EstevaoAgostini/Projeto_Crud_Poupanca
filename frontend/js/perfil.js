(async () => {
  await iniciarPagina();
  try {
    const { perfil } = await chamar('perfil.php');
    el('p-nome').textContent = perfil.nome;
    el('p-email').textContent = perfil.email;
    el('p-cpf').textContent = perfil.cpf;
    el('p-conta').textContent = perfil.numero_conta;
    el('p-criada').textContent = dataLonga(perfil.criado_em);

    el('nome-conta').value = perfil.nome;
    el('form-nome-conta').addEventListener('submit', async (evento) => {
      evento.preventDefault();
      const nome = el('nome-conta').value.trim();
      if (nome.length < 3 || nome.length > 100) {
        return mostrarAlerta('alerta', 'O nome deve ter entre 3 e 100 caracteres.');
      }

      const botao = el('btn-salvar-nome');
      botao.disabled = true;
      botao.textContent = 'Salvando...';
      try {
        const resultado = await chamar('perfil.php', { metodo: 'PUT', corpo: { nome } });
        el('nome-conta').value = resultado.nome;
        el('p-nome').textContent = resultado.nome;
        el('topo-nome').textContent = resultado.nome;
        mostrarAlerta('alerta', 'Nome da conta atualizado com sucesso.', 'ok');
      } catch (erro) {
        mostrarAlerta('alerta', erro.message);
      } finally {
        botao.textContent = 'Salvar nome';
        botao.disabled = false;
      }
    });

    el('btn-excluir-conta').addEventListener('click', async () => {
      const confirmou = window.confirm(
        'Tem certeza de que deseja excluir sua conta? Esta ação é permanente e apagará seu saldo e histórico de transações.'
      );
      if (!confirmou) return;

      const botao = el('btn-excluir-conta');
      botao.disabled = true;
      try {
        await chamar('perfil.php', { metodo: 'DELETE' });
        botao.textContent = 'Conta excluída';
        mostrarAlerta('alerta', 'Conta excluída com sucesso. Redirecionando para o login...', 'ok');
        window.setTimeout(() => {
          location.href = 'index.html';
        }, 1500);
      } catch (erro) {
        mostrarAlerta('alerta', erro.message);
        botao.disabled = false;
      }
    });
  } catch (erro) {
    mostrarAlerta('alerta', erro.message);
  }
})();
