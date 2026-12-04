(async () => {
  console.log('[perfil] perfil.js carregado.');
  configurarAcoesPerfil();

  try {
    await iniciarPagina();
    const { perfil } = await chamar('perfil.php');
    el('p-nome').textContent = perfil.nome;
    el('p-email').textContent = perfil.email;
    el('p-cpf').textContent = perfil.cpf;
    el('p-conta').textContent = perfil.numero_conta;
    el('p-criada').textContent = dataLonga(perfil.criado_em);

    el('nome-conta').value = perfil.nome;
  } catch (erro) {
    console.error('[perfil] Falha ao carregar os dados do perfil:', erro);
    mostrarAlerta('alerta', erro.message);
  }

  function configurarAcoesPerfil() {
    el('form-nome-conta').addEventListener('submit', async (evento) => {
      evento.preventDefault();
      console.log('[perfil] Evento de envio do formulário recebido.');
      const nome = el('nome-conta').value.trim();
      if (nome.length < 3 || nome.length > 100) {
        console.warn('[perfil] Nome não enviado: deve ter entre 3 e 100 caracteres.');
        return mostrarAlerta('alerta', 'O nome deve ter entre 3 e 100 caracteres.');
      }

      const botao = el('btn-salvar-nome');
      botao.disabled = true;
      botao.textContent = 'Salvando...';
      try {
        console.log('[perfil] Enviando solicitação para atualizar nome.');
        const resultado = await chamar('perfil.php', { metodo: 'PUT', corpo: { nome } });
        el('nome-conta').value = resultado.nome;
        el('p-nome').textContent = resultado.nome;
        el('topo-nome').textContent = resultado.nome;
        console.log('[perfil] Nome atualizado com sucesso pela API.');
        mostrarAlerta('alerta', 'Nome da conta atualizado com sucesso.', 'ok');
      } catch (erro) {
        console.error('[perfil] Falha ao atualizar nome:', erro);
        mostrarAlerta('alerta', erro.message);
      } finally {
        botao.textContent = 'Salvar nome';
        botao.disabled = false;
      }
    });

    el('btn-excluir-conta').addEventListener('click', async () => {
      console.log('[perfil] Clique em excluir conta recebido.');
      const confirmou = window.confirm(
        'Tem certeza de que deseja excluir sua conta? Esta ação é permanente e apagará seu saldo e histórico de transações.'
      );
      if (!confirmou) {
        console.log('[perfil] Exclusão da conta cancelada pelo usuário.');
        return;
      }

      const botao = el('btn-excluir-conta');
      botao.disabled = true;
      try {
        console.log('[perfil] Enviando solicitação para excluir a conta.');
        await chamar('perfil.php', { metodo: 'DELETE' });
        console.log('[perfil] Conta excluída com sucesso pela API.');
        botao.textContent = 'Conta excluída';
        mostrarAlerta('alerta', 'Conta excluída com sucesso. Redirecionando para o login...', 'ok');
        window.setTimeout(() => {
          location.href = 'index.html';
        }, 1500);
      } catch (erro) {
        console.error('[perfil] Falha ao excluir a conta:', erro);
        mostrarAlerta('alerta', erro.message);
        botao.disabled = false;
      }
    });
  }
})();
