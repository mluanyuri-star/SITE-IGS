
async function igsApi(tipo, corpo) {
  const resposta = await fetch(`/api/registros.php?tipo=${encodeURIComponent(tipo)}`, {
    method: corpo ? "POST" : "GET",
    credentials: "same-origin",
    cache: "no-store",
    headers: corpo ? {"Content-Type":"application/json", "X-IGS-CSRF":window.IGS_CSRF || ""} : {},
    body: corpo ? JSON.stringify(corpo) : undefined
  });
  if (resposta.status === 401) { window.location.href = "/api/login.php"; throw new Error("Sessão expirada."); }
  let dados;
  try { dados = await resposta.json(); } catch {throw new Error("Resposta inválida do servidor.");}
  if (!resposta.ok) throw new Error(dados.erro || "Falha no servidor.");
  return dados;
}
function igsAviso(erro) { alert("Não foi possível salvar ou carregar os dados: " + erro.message); }
const CHAVE = "igs_manutencao_v1";

const $ = id => document.getElementById(id);

let registros = [];
async function carregarRegistros() {
  try {
    registros = (await igsApi("manutencoes")).registros;
    renderizar();
  } catch (erro) { igsAviso(erro); }
}
function escapar(valor) {
  return String(valor ?? "").replace(/[&<>"']/g, caractere => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  })[caractere]);
}

function formatarData(valor) {
  return valor
    ? new Date(valor + "T12:00:00").toLocaleDateString("pt-BR")
    : "—";
}

function celula(valor) {
  return valor
    ? escapar(valor)
    : '<span class="muted">—</span>';
}

function renderizar() {
  const termo = $("busca").value
    .trim()
    .toLocaleLowerCase("pt-BR");

  const filtro = $("filtro").value;

  const itens = registros.filter(registro => {
    const correspondeSituacao =
      !filtro || registro.status === filtro;

    const correspondeBusca = [
      registro.local,
      registro.pendencia,
      registro.feito,
      registro.responsavel
    ].some(valor =>
      String(valor || "")
        .toLocaleLowerCase("pt-BR")
        .includes(termo)
    );

    return correspondeSituacao && correspondeBusca;
  });

  $("total").textContent = registros.length;

  $("pendentes").textContent = registros.filter(
    registro => registro.status === "Pendente"
  ).length;

  $("andamento").textContent = registros.filter(
    registro => registro.status === "Em andamento"
  ).length;

  $("concluidas").textContent = registros.filter(
    registro => registro.status === "Concluída"
  ).length;

  $("linhas").innerHTML = itens.map(registro => {
    const classe = {
      "Pendente": "pendente",
      "Em andamento": "andamento",
      "Concluída": "concluida"
    }[registro.status] || "pendente";

    return `
      <tr>
        <td>${celula(registro.local)}</td>
        <td>${celula(registro.pendencia)}</td>
        <td>${celula(registro.feito)}</td>
        <td>${celula(registro.responsavel)}</td>
        <td>${formatarData(registro.inicio)}</td>
        <td>${formatarData(registro.fim)}</td>

        <td>
          <span class="badge ${classe}">
            ${escapar(registro.status)}
          </span>
        </td>

        <td>
          <div class="rowactions">
            <button data-edit="${registro.id}">
              Editar
            </button>

            <button data-delete="${registro.id}">
              Excluir
            </button>
          </div>
        </td>
      </tr>
    `;
  }).join("") || `
    <tr>
      <td colspan="8">Nenhum registro encontrado.</td>
    </tr>
  `;

  $("contagem").textContent =
    `Exibindo ${itens.length} de ${registros.length} registros`;
}

function abrirModal(registro) {
  $("form").reset();
  $("id").value = registro?.id ?? "";

  const campos = [
    "local",
    "pendencia",
    "feito",
    "responsavel",
    "inicio",
    "fim",
    "status"
  ];

  if (registro) {
    campos.forEach(campo => {
      $(campo).value = registro[campo] ?? "";
    });
  }

  $("tituloModal").textContent = registro
    ? "Editar manutenção"
    : "Nova manutenção";

  $("modal").showModal();
}

$("novo").addEventListener("click", () => abrirModal());

$("fechar").addEventListener("click", () => {
  $("modal").close();
});

$("cancelar").addEventListener("click", () => {
  $("modal").close();
});

$("busca").addEventListener("input", renderizar);
$("filtro").addEventListener("change", renderizar);

$("form").addEventListener("submit", async evento => {
  evento.preventDefault();

  const id = Number($("id").value);

  const registro = {
    id: id || Date.now(),
    local: $("local").value.trim(),
    pendencia: $("pendencia").value.trim(),
    feito: $("feito").value.trim(),
    responsavel: $("responsavel").value.trim(),
    inicio: $("inicio").value,
    fim: $("fim").value,
    status: $("status").value
  };

  if (
    registro.inicio &&
    registro.fim &&
    registro.fim < registro.inicio
  ) {
    alert("A finalização não pode ser anterior ao início.");
    return;
  }

  try {
    await igsApi("manutencoes", {acao:"salvar",registro});
    await carregarRegistros();
    $("modal").close();
  } catch (erro) { igsAviso(erro); }
});

$("linhas").addEventListener("click", async evento => {
  const botao = evento.target.closest("button");

  if (!botao) return;

  if (botao.dataset.edit) {
    const registro = registros.find(
      item => item.id === Number(botao.dataset.edit)
    );

    if (registro) {
      abrirModal(registro);
    }
  }

  if (botao.dataset.delete) {
    const id = Number(botao.dataset.delete);

    if (confirm("Excluir este registro de manutenção?")) {
      try {
        await igsApi("manutencoes", {acao:"excluir",id});
        await carregarRegistros();
      } catch (erro) { igsAviso(erro); }
    }
  }
});

$("exportar").addEventListener("click", () => {
  const cabecalhos = [
    "Local ou item",
    "Serviço pendente",
    "O que foi feito",
    "Responsável",
    "Data de início",
    "Finalização",
    "Situação"
  ];

  const campos = [
    "local",
    "pendencia",
    "feito",
    "responsavel",
    "inicio",
    "fim",
    "status"
  ];

  const linhas = [
    cabecalhos,
    ...registros.map(registro =>
      campos.map(campo => registro[campo] ?? "")
    )
  ];

  const csv = linhas.map(linha =>
    linha.map(valor =>
      `"${String(valor).replaceAll('"', '""')}"`
    ).join(";")
  ).join("\r\n");

  const arquivo = new Blob(
    ["\uFEFF" + csv],
    { type: "text/csv;charset=utf-8" }
  );

  const url = URL.createObjectURL(arquivo);
  const link = document.createElement("a");

  link.href = url;
  link.download = "manutencao_igs.csv";
  link.click();

  setTimeout(() => URL.revokeObjectURL(url), 1000);
});

carregarRegistros();