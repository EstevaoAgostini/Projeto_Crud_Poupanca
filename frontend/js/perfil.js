(async () => {
  await iniciarPagina();
  try {
    const { perfil } = await chamar('perfil.php');
    el('p-nome').textContent = perfil.nome;
    el('p-email').textContent = perfil.email;
    el('p-cpf').textContent = perfil.cpf;
    el('p-conta').textContent = perfil.numero_conta;
    el('p-criada').textContent = dataLonga(perfil.criado_em);
  } catch (erro) {
    mostrarAlerta('alerta', erro.message);
  }
})();
