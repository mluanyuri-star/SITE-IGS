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
function igsAviso(erro) { alert(erro.message || "Não foi possível concluir a operação."); }
document.addEventListener("DOMContentLoaded", () => {
  const $ = id => document.getElementById(id);
  let patrimonios = [];
  let saidas = [];
  function preencherListaDePatrimonios() {
    const seletor = $("saidaPatrimonio");
    const selecionado = seletor.value;
    seletor.replaceChildren(new Option("Selecione um patrimônio", ""));
    patrimonios.forEach(bem => {
      const opcao = new Option(`${bem.numero} — ${bem.item}${bem.etiqueta ? ` (${bem.etiqueta})` : ""}${Number(bem.baixado) === 1 ? " — BAIXADO" : ""}`, String(bem.id));
      if (Number(bem.baixado) === 1) opcao.disabled = true;
      seletor.add(opcao);
    });
    seletor.value = selecionado;
  }
  async function carregarPatrimonios() {
    try {
      patrimonios = (await igsApi("patrimonios")).registros;
      renderizarPatrimonios();
      preencherListaDePatrimonios();
    } catch (erro) { igsAviso(erro); }
  }
  async function carregarSaidas() {
    try { saidas = (await igsApi("saidas")).registros; renderizarSaidas(); }
    catch (erro) { igsAviso(erro); }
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

  function celula(valor) {
    return valor
      ? escapar(valor)
      : '<span class="muted">—</span>';
  }

  function formatarData(valor) {
    return valor
      ? new Date(`${valor}T12:00:00`).toLocaleDateString("pt-BR")
      : "—";
  }

  function formatarValor(valor) {
    if (valor === "" || valor === null || valor === undefined) {
      return "—";
    }

    return Number(valor).toLocaleString("pt-BR", {
      style: "currency",
      currency: "BRL"
    });
  }

  function proximoNumero(lista) {
    const numeros = lista.map(item => Number(item.numero) || 0);
    return Math.max(0, ...numeros) + 1;
  }

  function classeSituacao(situacao) {
    if (
      situacao === "No local" ||
      situacao === "Devolvido"
    ) {
      return "concluida";
    }

    if (
      situacao === "Com responsável" ||
      situacao === "Em aberto"
    ) {
      return "andamento";
    }

    return "pendente";
  }

  function renderizarPatrimonios() {
    const termo = $("buscaPatrimonio").value
      .trim()
      .toLocaleLowerCase("pt-BR");

    const filtro = $("filtroPatrimonio").value;

    const filtrados = patrimonios.filter(item => {
      const baixado = Number(item.baixado) === 1;
      const correspondeSituacao = filtro === "Baixado"
        ? baixado
        : filtro === "Todos"
          ? true
          : filtro === "Ativos" || !filtro
            ? !baixado
            : !baixado && item.situacao === filtro;

      const campos = [
        item.numero,
        item.etiqueta,
        item.categoria,
        item.item,
        item.marca,
        item.modelo,
        item.serie,
        item.setor,
        item.local,
        item.responsavel
      ];

      const correspondeBusca = campos.some(valor =>
        String(valor ?? "")
          .toLocaleLowerCase("pt-BR")
          .includes(termo)
      );

      return correspondeSituacao && correspondeBusca;
    });

    $("patTotal").textContent = patrimonios.filter(
      item => Number(item.baixado) !== 1
    ).length;

    $("patBaixados").textContent = patrimonios.filter(
      item => Number(item.baixado) === 1
    ).length;

    $("patLocal").textContent = patrimonios.filter(
      item => Number(item.baixado) !== 1 && item.situacao === "No local"
    ).length;

    $("patResponsavel").textContent = patrimonios.filter(
      item => Number(item.baixado) !== 1 && item.situacao === "Com responsável"
    ).length;

    $("patLocados").textContent = patrimonios.filter(
      item => Number(item.baixado) !== 1 && item.situacao === "Locado / emprestado"
    ).length;

    $("linhasPatrimonio").innerHTML = filtrados.map(item => `
      <tr>
        <td>${celula(item.numero)}</td>
        <td>${celula(item.etiqueta)}</td>
        <td>${celula(item.categoria)}</td>
        <td>${celula(item.item)}</td>
        <td>${celula(item.marca)}</td>
        <td>${celula(item.modelo)}</td>
        <td>${celula(item.serie)}</td>
        <td>${formatarData(item.aquisicao)}</td>
        <td>${formatarValor(item.valor)}</td>
        <td>${celula(item.setor)}</td>
        <td>${celula(item.local)}</td>
        <td>${celula(item.responsavel)}</td>
        <td>${celula(item.tipoResponsavel)}</td>
        <td>${celula(item.conservacao)}</td>

        <td>
          <span class="badge ${classeSituacao(item.situacao)}">
            ${Number(item.baixado) === 1 ? "Baixado" : escapar(item.situacao)}
          </span>
        </td>

        <td>${formatarData(item.conferencia)}</td>
        <td>${celula(item.observacoes)}${Number(item.baixado) === 1 ? `<div class="muted"><strong>Baixa:</strong> ${formatarData(item.data_baixa)} — ${escapar(item.motivo_baixa || "—")} (${escapar(item.responsavel_baixa || "—")})</div>` : ""}</td>

        <td>
          <div class="rowactions">
            ${Number(item.baixado) === 1 ? `
              <span class="muted" title="${escapar(`Baixa: ${item.data_baixa || 'sem data'} | Motivo: ${item.motivo_baixa || '-'} | Responsavel: ${item.responsavel_baixa || '-'}`)}">Baixado — detalhes</span>
            ` : `
              <button data-editar-patrimonio="${item.id}">Editar</button>
              <button data-baixar-patrimonio="${item.id}">Registrar baixa</button>
              <button data-excluir-patrimonio="${item.id}">Excluir</button>
            `}
          </div>
        </td>
      </tr>
    `).join("") || `
      <tr>
        <td colspan="18">Nenhum patrimônio encontrado.</td>
      </tr>
    `;

    $("contagemPatrimonio").textContent =
      `Exibindo ${filtrados.length} registro(s) — ${patrimonios.filter(item => Number(item.baixado) !== 1).length} ativo(s), ${patrimonios.filter(item => Number(item.baixado) === 1).length} baixado(s)`;
  }

  function abrirPatrimonio(item) {
    $("formPatrimonio").reset();
    $("patId").value = item?.id ?? "";

    $("numeroPatrimonio").value =
      item?.numero ?? proximoNumero(patrimonios);

    const campos = {
      numeroEtiqueta: "etiqueta",
      categoria: "categoria",
      itemDescricao: "item",
      marca: "marca",
      modelo: "modelo",
      numeroSerie: "serie",
      dataAquisicao: "aquisicao",
      valor: "valor",
      setor: "setor",
      localExato: "local",
      responsavelAtual: "responsavel",
      tipoResponsavel: "tipoResponsavel",
      conservacao: "conservacao",
      situacaoPatrimonio: "situacao",
      ultimaConferencia: "conferencia",
      observacoesPatrimonio: "observacoes"
    };

    if (item) {
      Object.entries(campos).forEach(([id, propriedade]) => {
        $(id).value = item[propriedade] ?? "";
      });
    }

    $("tituloPatrimonio").textContent = item
      ? "Editar patrimônio"
      : "Novo patrimônio";

    $("modalPatrimonio").showModal();
  }

  function renderizarSaidas() {
    const termo = $("buscaSaida").value
      .trim()
      .toLocaleLowerCase("pt-BR");

    const filtro = $("filtroSaida").value;

    const filtradas = saidas.filter(saida => {
      const correspondeSituacao =
        !filtro || saida.situacao === filtro;

      const campos = [
        saida.numero,
        saida.patrimonio,
        saida.etiqueta,
        saida.item,
        saida.responsavel,
        saida.destino,
        saida.contato
      ];

      const correspondeBusca = campos.some(valor =>
        String(valor ?? "")
          .toLocaleLowerCase("pt-BR")
          .includes(termo)
      );

      return correspondeSituacao && correspondeBusca;
    });

    $("linhasSaidas").innerHTML = filtradas.map(saida => `
      <tr>
        <td>${celula(saida.numero)}</td>
        <td>${celula(saida.patrimonio)}</td>
        <td>${celula(saida.etiqueta)}</td>
        <td>${celula(saida.item)}</td>
        <td>${celula(saida.responsavel)}</td>
        <td>${celula(saida.tipo)}</td>
        <td>${celula(saida.contato)}</td>
        <td>${celula(saida.destino)}</td>
        <td>${formatarData(saida.dataSaida)}</td>
        <td>${formatarData(saida.prevista)}</td>
        <td>${formatarData(saida.real)}</td>

        <td>
          <span class="badge ${classeSituacao(saida.situacao)}">
            ${escapar(saida.situacao)}
          </span>
        </td>

        <td>${celula(saida.condicao)}</td>
        <td>${celula(saida.observacoes)}</td>

        <td>
          <div class="rowactions">
            <button data-editar-saida="${saida.id}">
              Editar
            </button>

            <span class="muted" title="Movimentações são preservadas no histórico">Histórico preservado</span>
          </div>
        </td>
      </tr>
    `).join("") || `
      <tr>
        <td colspan="15">Nenhuma saída encontrada.</td>
      </tr>
    `;

    $("contagemSaidas").textContent =
      `Exibindo ${filtradas.length} de ${saidas.length} saídas`;
  }

  function abrirSaida(saida) {
    $("formSaida").reset();
    $("saidaId").value = saida?.id ?? "";

    $("numeroRegistro").value =
      saida?.numero ?? proximoNumero(saidas);

    const campos = {
      saidaEtiqueta: "etiqueta",
      saidaItem: "item",
      saidaResponsavel: "responsavel",
      saidaTipo: "tipo",
      saidaContato: "contato",
      saidaDestino: "destino",
      dataSaida: "dataSaida",
      devolucaoPrevista: "prevista",
      devolucaoReal: "real",
      situacaoSaida: "situacao",
      condicaoDevolucao: "condicao",
      observacoesSaida: "observacoes"
    };

    if (saida) {
      Object.entries(campos).forEach(([id, propriedade]) => {
        $(id).value = saida[propriedade] ?? "";
      });
      $("saidaPatrimonio").value = String(saida.patrimonio_id ?? "");
    }

    $("tituloSaida").textContent = saida
      ? "Editar saída"
      : "Nova saída";

    $("modalSaida").showModal();
  }

  function exportarCsv(nome, cabecalhos, campos, lista) {
    const linhas = [
      cabecalhos,
      ...lista.map(item =>
        campos.map(campo => item[campo] ?? "")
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
    link.download = nome;
    link.click();

    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  document.querySelectorAll("[data-pat-tab]").forEach(botao => {
    botao.addEventListener("click", () => {
      document.querySelectorAll("[data-pat-tab]").forEach(item => {
        item.classList.toggle("active", item === botao);
      });

      document.querySelectorAll(".pat-tab").forEach(aba => {
        aba.classList.toggle(
          "active",
          aba.id === `pat-${botao.dataset.patTab}`
        );
      });
    });
  });

  document.querySelectorAll("[data-close]").forEach(botao => {
    botao.addEventListener("click", () => {
      $(botao.dataset.close).close();
    });
  });

  $("novoPatrimonio").addEventListener("click", () => {
    abrirPatrimonio();
  });

  $("buscaPatrimonio").addEventListener(
    "input",
    renderizarPatrimonios
  );

  $("filtroPatrimonio").addEventListener(
    "change",
    renderizarPatrimonios
  );

  $("formPatrimonio").addEventListener("submit", async evento => {
    evento.preventDefault();

    const idExistente = Number($("patId").value);

    const registro = {
      id: idExistente || Date.now(),
      numero: Number($("numeroPatrimonio").value),
      etiqueta: $("numeroEtiqueta").value.trim(),
      categoria: $("categoria").value.trim(),
      item: $("itemDescricao").value.trim(),
      marca: $("marca").value.trim(),
      modelo: $("modelo").value.trim(),
      serie: $("numeroSerie").value.trim(),
      aquisicao: $("dataAquisicao").value,
      valor: $("valor").value,
      setor: $("setor").value.trim(),
      local: $("localExato").value.trim(),
      responsavel: $("responsavelAtual").value.trim(),
      tipoResponsavel: $("tipoResponsavel").value.trim(),
      conservacao: $("conservacao").value.trim(),
      situacao: $("situacaoPatrimonio").value,
      conferencia: $("ultimaConferencia").value,
      observacoes: $("observacoesPatrimonio").value.trim()
    };

    try {
      await igsApi("patrimonios", {acao:"salvar",registro});
      await carregarPatrimonios();
      $("modalPatrimonio").close();
    } catch (erro) { igsAviso(erro); }
  });

  $("linhasPatrimonio").addEventListener("click", async evento => {
    const botao = evento.target.closest("button");

    if (!botao) return;

    if (botao.dataset.editarPatrimonio) {
      const item = patrimonios.find(
        patrimonio =>
          patrimonio.id === Number(botao.dataset.editarPatrimonio)
      );

      if (item) abrirPatrimonio(item);
    }

    if (botao.dataset.baixarPatrimonio) {
      const bem = patrimonios.find(item => String(item.id) === botao.dataset.baixarPatrimonio);
      if (bem && Number(bem.baixado) !== 1) {
        $("formBaixa").reset();
        $("baixaPatrimonioId").value = String(bem.id);
        $("baixaBemDescricao").textContent = `Patrimônio ${bem.numero}: ${bem.item}`;
        $("dataBaixa").value = (() => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,"0")}-${String(d.getDate()).padStart(2,"0")}`; })();
        $("modalBaixa").showModal();
      }
    }

    if (
      botao.dataset.excluirPatrimonio &&
      confirm("Excluir este patrimônio?")
    ) {
      try {
        await igsApi("patrimonios", {acao:"excluir",id:Number(botao.dataset.excluirPatrimonio)});
        await carregarPatrimonios();
      } catch (erro) { igsAviso(erro); }
    }
  });

  $("formBaixa").addEventListener("submit", async evento => {
    evento.preventDefault();
    const dados = {
      acao: "baixar",
      id: Number($("baixaPatrimonioId").value),
      data_baixa: $("dataBaixa").value,
      motivo_baixa: $("motivoBaixa").value.trim(),
      responsavel_baixa: $("responsavelBaixa").value.trim()
    };
    if (!dados.motivo_baixa || !dados.responsavel_baixa) {
      alert("Preencha a justificativa e o responsavel pela baixa."); return;
    }
    if (!confirm("Confirmar a baixa deste patrimonio? O registro e o historico serao preservados.")) return;
    try {
      await igsApi("patrimonios", dados);
      $("modalBaixa").close();
      await carregarPatrimonios();
    } catch (erro) { igsAviso(erro); }
  });

  $("exportarPatrimonio").addEventListener("click", () => {
    exportarCsv(
      "patrimonio_igs.csv",
      [
        "Nº",
        "Etiqueta",
        "Categoria",
        "Item",
        "Marca",
        "Modelo",
        "Nº Série",
        "Aquisição",
        "Valor",
        "Setor",
        "Local",
        "Responsável",
        "Tipo",
        "Conservação",
        "Situação",
        "Conferência",
        "Observações",
        "Baixado",
        "Data da baixa",
        "Motivo da baixa",
        "Responsável pela baixa"
      ],
      [
        "numero",
        "etiqueta",
        "categoria",
        "item",
        "marca",
        "modelo",
        "serie",
        "aquisicao",
        "valor",
        "setor",
        "local",
        "responsavel",
        "tipoResponsavel",
        "conservacao",
        "situacao",
        "conferencia",
        "observacoes",
        "baixado",
        "data_baixa",
        "motivo_baixa",
        "responsavel_baixa"
      ],
      patrimonios
    );
  });

  $("novaSaida").addEventListener("click", () => {
    abrirSaida();
  });

  $("buscaSaida").addEventListener(
    "input",
    renderizarSaidas
  );

  $("filtroSaida").addEventListener(
    "change",
    renderizarSaidas
  );

  $("saidaPatrimonio").addEventListener("change", () => {
    const bem = patrimonios.find(
      item => String(item.id) === $("saidaPatrimonio").value
    );

    if (bem) {
      $("saidaEtiqueta").value = bem.etiqueta ?? "";
      $("saidaItem").value = bem.item ?? "";
    }
  });

  $("formSaida").addEventListener("submit", async evento => {
    evento.preventDefault();

    if (
      $("dataSaida").value &&
      $("devolucaoPrevista").value &&
      $("devolucaoPrevista").value < $("dataSaida").value
    ) {
      alert(
        "A devolução prevista não pode ser anterior à data de saída."
      );

      return;
    }

    const idExistente = Number($("saidaId").value);

    const registro = {
      id: idExistente || Date.now(),
      numero: Number($("numeroRegistro").value),
      patrimonio_id: Number($("saidaPatrimonio").value),
      // O servidor confere o ID e preenche os dados de identificação do bem.
      patrimonio: "",
      etiqueta: $("saidaEtiqueta").value.trim(),
      item: $("saidaItem").value.trim(),
      responsavel: $("saidaResponsavel").value.trim(),
      tipo: $("saidaTipo").value.trim(),
      contato: $("saidaContato").value.trim(),
      destino: $("saidaDestino").value.trim(),
      dataSaida: $("dataSaida").value,
      prevista: $("devolucaoPrevista").value,
      real: $("devolucaoReal").value,
      situacao: $("situacaoSaida").value,
      condicao: $("condicaoDevolucao").value.trim(),
      observacoes: $("observacoesSaida").value.trim()
    };

    try {
      await igsApi("saidas", {acao:"salvar",registro});
      await carregarSaidas();
      $("modalSaida").close();
    } catch (erro) { igsAviso(erro); }
  });

  $("linhasSaidas").addEventListener("click", async evento => {
    const botao = evento.target.closest("button");

    if (!botao) return;

    if (botao.dataset.editarSaida) {
      const saida = saidas.find(
        item =>
          item.id === Number(botao.dataset.editarSaida)
      );

      if (saida) abrirSaida(saida);
    }

    if (
      botao.dataset.excluirSaida &&
      confirm("Excluir esta saída?")
    ) {
      try {
        await igsApi("saidas", {acao:"excluir",id:Number(botao.dataset.excluirSaida)});
        await carregarSaidas();
      } catch (erro) { igsAviso(erro); }
    }
  });

  $("exportarSaidas").addEventListener("click", () => {
    exportarCsv(
      "saidas_igs.csv",
      [
        "Registro",
        "Patrimônio",
        "Etiqueta",
        "Item",
        "Responsável",
        "Tipo",
        "Contato",
        "Destino",
        "Saída",
        "Prevista",
        "Real",
        "Situação",
        "Condição",
        "Observações"
      ],
      [
        "numero",
        "patrimonio",
        "etiqueta",
        "item",
        "responsavel",
        "tipo",
        "contato",
        "destino",
        "dataSaida",
        "prevista",
        "real",
        "situacao",
        "condicao",
        "observacoes"
      ],
      saidas
    );
  });

  carregarPatrimonios();
  carregarSaidas();
});