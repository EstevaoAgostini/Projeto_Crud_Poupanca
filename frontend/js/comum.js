// Funções usadas por todas as páginas do frontend.
const API = '../../backend/';
const MESES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
const MESES_LONGOS = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

const el = (id) => document.getElementById(id);

// Chama um arquivo PHP e devolve o JSON. Em caso de erro, lança Error com a mensagem.
async function chamar(arquivo, { metodo = 'GET', corpo = null, consulta = null } = {}) {
  let url = API + arquivo;
  if (consulta) url += '?' + new URLSearchParams(consulta);

  const opcoes = { method: metodo, headers: {} };
  if (corpo) {
    opcoes.headers['Content-Type'] = 'application/json';
    opcoes.body = JSON.stringify(corpo);
  }

  let resposta;
  try {
    resposta = await fetch(url, opcoes);
  } catch (e) {
    console.error('Falha de conexão com ' + url, e);
    throw new Error(`Não foi possível conectar à API (${arquivo}). Verifique o endereço do site e se o Apache do USBWebserver está ativo.`);
  }

  let dados;
  try {
    dados = await resposta.json();
  } catch (e) {
    const tipo = resposta.headers.get('Content-Type') || 'desconhecido';
    console.error(`Resposta inválida de ${url} (HTTP ${resposta.status}, ${tipo})`, e);
    const formato = tipo.toLowerCase().includes('text/html') ? 'HTML, não JSON' : 'JSON inválido';
    throw new Error(`A API (${arquivo}) respondeu com ${formato} (HTTP ${resposta.status}). Verifique os erros do PHP no USBWebserver.`);
  }

  if (!dados || typeof dados !== 'object' || Array.isArray(dados)) {
    console.error(`Formato JSON inesperado de ${url}`, dados);
    throw new Error(`A API (${arquivo}) retornou JSON em um formato inesperado. Verifique a resposta do PHP no USBWebserver.`);
  }

  if (resposta.status === 401 && !document.body.classList.contains('auth')) {
    location.href = 'index.html';
    throw new Error(dados.erro);
  }
  if (!dados.ok) {
    if (dados.detalhe) console.error(dados.detalhe);
    throw new Error(dados.erro || 'Algo deu errado.');
  }
  return dados;
}

// ---------- formatação ----------
const moeda = (n) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(n);

function dataCurta(texto) { // '2026-11-13 10:00:00' -> '13 nov 2026'
  const [a, m, d] = texto.slice(0, 10).split('-');
  return `${d} ${MESES[m - 1]} ${a}`;
}
function dataLonga(texto) { // -> '03 de novembro de 2026'
  const [a, m, d] = texto.slice(0, 10).split('-');
  return `${d} de ${MESES_LONGOS[m - 1]} de ${a}`;
}
function dataBR(iso) { // '2026-11-13' -> '13/11/2026'
  const [a, m, d] = iso.split('-');
  return `${d}/${m}/${a}`;
}

// ---------- avisos ----------
function mostrarAlerta(id, mensagem, tipo = 'erro') {
  const caixa = el(id);
  caixa.textContent = mensagem;
  caixa.className = 'alerta alerta-' + tipo;
  caixa.hidden = false;
}
function esconderAlerta(id) { el(id).hidden = true; }

// ---------- campo de dinheiro: o usuário digita só números e o campo vira 1.234,56 ----------
function campoDinheiro(input, aoMudar) {
  const atualizar = () => {
    const digitos = input.value.replace(/\D/g, '').slice(0, 9);
    const centavos = parseInt(digitos || '0', 10);
    input.value = (centavos / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (aoMudar) aoMudar(centavos);
  };
  input.addEventListener('input', atualizar);
  atualizar();
}

// ---------- linhas de tabela de transações (painel e extrato) ----------
function linhasTabela(lista) {
  return lista.map((t) => {
    const dep = t.tipo === 'DEPOSITO';
    return `<tr>
      <td>${dataCurta(t.data_hora)}</td>
      <td><span class="tag ${dep ? 'tag-dep' : 'tag-saq'}">${dep ? 'Depósito' : 'Saque'}</span></td>
      <td class="${dep ? 'pos' : 'neg'}">${dep ? '+ ' : '− '}${moeda(t.valor)}</td>
      <td>${moeda(t.saldo_apos)}</td>
    </tr>`;
  }).join('');
}

// ---------- estrutura das páginas logadas ----------
function montarMenu() {
  const itens = [
    ['painel.html', 'Painel'], ['depositar.html', 'Depositar'], ['sacar.html', 'Sacar'],
    ['extrato.html', 'Extrato'], ['perfil.html', 'Meu perfil'],
  ];
  const atual = location.pathname.split('/').pop();
  el('menu').innerHTML = '<span class="etiqueta">Sua conta</span>' + itens.map(([arq, nome]) =>
    `<a href="${arq}"${arq === atual ? ' aria-current="page"' : ''}>${nome}</a>`).join('');
}

async function sair() {
  try { await chamar('logout.php', { metodo: 'POST' }); } catch (e) { /* segue para o login mesmo assim */ }
  location.href = 'index.html';
}

// Toda página logada começa com isto: confirma o login, preenche o cabeçalho e devolve os dados.
async function iniciarPagina() {
  const { usuario } = await chamar('sessao.php');
  el('topo-conta').textContent = 'Conta ' + usuario.numero_conta;
  el('topo-nome').textContent = usuario.nome;
  montarMenu();
  el('btn-sair').addEventListener('click', sair);
  return usuario;
}
