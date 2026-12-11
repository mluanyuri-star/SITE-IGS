<?php
require __DIR__ . "/api/proteger.php";
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Patrimônio | Instituto Germinando Sons</title>
  <link rel="stylesheet" href="style.css">
  <script>window.IGS_CSRF = <?= json_encode($_SESSION['igs_csrf'] ?? ($_SESSION['igs_csrf'] = bin2hex(random_bytes(32))), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
</head>

<body>
  <div class="layout">
    <aside>
      <div class="brand">
        <img src="logo-igs.png" alt="Instituto Germinando Sons">
      </div>

      <div class="navlabel">GESTÃO INTERNA</div>

      <a class="nav" href="index.php">
        ▦ &nbsp; Manutenções
      </a>

      <a class="nav active" href="patrimonio.php">
        ▣ &nbsp; Patrimônio
      </a>

      <div class="asidefoot">
        Controle administrativo do IGS<br>
        <span>Dados compartilhados com o servidor MySQL</span>
      </div>
      <form method="post" action="/api/logout.php" style="margin: 12px;">
        <button type="submit" style="cursor:pointer;padding:8px 12px;">Sair da conta</button>
      </form>
    </aside>

    <main>
      <header>
        <div>
          <div class="eyebrow">GESTÃO INTERNA / PATRIMÔNIO</div>
          <h1>Controle patrimonial</h1>
          <p>Inventário de bens, equipamentos e instrumentos do IGS.</p>
        </div>

        <button class="primary" id="novoPatrimonio">
          ＋ Novo patrimônio
        </button>
      </header>

      <section class="metrics" style="grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));">
        <div class="metric">
          <span>Patrimônios ativos</span>
          <strong id="patTotal">0</strong>
          <small>Bens que não receberam baixa</small>
        </div>

        <div class="metric">
          <span>Patrimônios baixados</span>
          <strong id="patBaixados">0</strong>
          <small>Registros preservados no histórico</small>
        </div>

        <div class="metric">
          <span>No local</span>
          <strong id="patLocal">0</strong>
          <small>Disponíveis no IGS</small>
        </div>

        <div class="metric">
          <span>Com responsável</span>
          <strong id="patResponsavel">0</strong>
          <small>Sob responsabilidade</small>
        </div>

        <div class="metric">
          <span>Locados</span>
          <strong id="patLocados">0</strong>
          <small>Fora do local</small>
        </div>
      </section>

      <div class="subnav">
        <button class="active" data-pat-tab="bens">
          Cadastro patrimonial
        </button>

        <button data-pat-tab="saidas">
          Locações e saídas
        </button>
      </div>

      <section class="pat-tab active" id="pat-bens">
        <section class="panel">
          <div class="panelhead">
            <div>
              <h2>Inventário patrimonial</h2>
              <p>A numeração inicia em 1</p>
            </div>

            <button class="secondary" id="exportarPatrimonio">
              ↓ Exportar CSV
            </button>
          </div>

          <div class="tools">
            <label class="search">
              <span>⌕</span>
              <input
                id="buscaPatrimonio"
                placeholder="Buscar item, etiqueta, marca ou responsável..."
              >
            </label>

            <select id="filtroPatrimonio">
              <option value="Ativos" selected>Patrimônios ativos</option>
              <option value="Baixado">Patrimônios baixados</option>
              <option value="Todos">Todos os registros</option>
              <option disabled>──────────────</option>
              <option>No local</option>
              <option>Com responsável</option>
              <option>Locado / emprestado</option>
              <option>Em manutenção</option>
            </select>
          </div>

          <div class="tablewrap">
            <table class="wide-table">
              <thead>
                <tr>
                  <th>Nº</th>
                  <th>ETIQUETA</th>
                  <th>CATEGORIA</th>
                  <th>ITEM</th>
                  <th>MARCA</th>
                  <th>MODELO</th>
                  <th>Nº SÉRIE</th>
                  <th>AQUISIÇÃO</th>
                  <th>VALOR</th>
                  <th>SETOR</th>
                  <th>LOCAL</th>
                  <th>RESPONSÁVEL</th>
                  <th>TIPO</th>
                  <th>CONSERVAÇÃO</th>
                  <th>SITUAÇÃO</th>
                  <th>CONFERÊNCIA</th>
                  <th>OBSERVAÇÕES</th>
                  <th>AÇÕES</th>
                </tr>
              </thead>

              <tbody id="linhasPatrimonio"></tbody>
            </table>
          </div>

          <div class="bottom" id="contagemPatrimonio"></div>
        </section>
      </section>

      <section class="pat-tab" id="pat-saidas">
        <section class="panel">
          <div class="panelhead">
            <div>
              <h2>Locações e saídas</h2>
              <p>Histórico de movimentações e devoluções</p>
            </div>

            <div class="panelbuttons">
              <button class="secondary" id="exportarSaidas">
                ↓ Exportar CSV
              </button>

              <button class="primary" id="novaSaida">
                ＋ Nova saída
              </button>
            </div>
          </div>

          <div class="tools">
            <label class="search">
              <span>⌕</span>
              <input
                id="buscaSaida"
                placeholder="Buscar item, responsável ou destino..."
              >
            </label>

            <select id="filtroSaida">
              <option value="">Todas as situações</option>
              <option>Em aberto</option>
              <option>Devolvido</option>
              <option>Atrasado</option>
            </select>
          </div>

          <div class="tablewrap">
            <table class="wide-table">
              <thead>
                <tr>
                  <th>REGISTRO</th>
                  <th>PATRIMÔNIO</th>
                  <th>ETIQUETA</th>
                  <th>ITEM</th>
                  <th>RESPONSÁVEL</th>
                  <th>TIPO</th>
                  <th>CONTATO</th>
                  <th>DESTINO</th>
                  <th>SAÍDA</th>
                  <th>PREVISTA</th>
                  <th>REAL</th>
                  <th>SITUAÇÃO</th>
                  <th>CONDIÇÃO</th>
                  <th>OBSERVAÇÕES</th>
                  <th>AÇÕES</th>
                </tr>
              </thead>

              <tbody id="linhasSaidas"></tbody>
            </table>
          </div>

          <div class="bottom" id="contagemSaidas"></div>
        </section>
      </section>

      <footer>
        Instituto Germinando Sons · Sistema de gestão interna
      </footer>
    </main>
  </div>

  <dialog id="modalPatrimonio">
    <form id="formPatrimonio">
      <div class="modalhead">
        <div>
          <div class="eyebrow">INVENTÁRIO DO IGS</div>
          <h2 id="tituloPatrimonio">Novo patrimônio</h2>
        </div>

        <button
          type="button"
          class="icon"
          data-close="modalPatrimonio"
        >×</button>
      </div>

      <input type="hidden" id="patId">

      <div class="fields">
        <label>
          Nº Patrimônio
          <input id="numeroPatrimonio" readonly>
        </label>

        <label>
          Nº Etiqueta
          <input id="numeroEtiqueta">
        </label>

        <label>
          Categoria
          <input id="categoria">
        </label>

        <label>
          Item / Descrição *
          <input id="itemDescricao" required>
        </label>

        <label>
          Marca
          <input id="marca">
        </label>

        <label>
          Modelo
          <input id="modelo">
        </label>

        <label>
          Nº Série
          <input id="numeroSerie">
        </label>

        <label>
          Data de Aquisição
          <input id="dataAquisicao" type="date">
        </label>

        <label>
          Valor
          <input id="valor" type="number" min="0" step="0.01">
        </label>

        <label>
          Setor / Área
          <input id="setor">
        </label>

        <label>
          Local Exato
          <input id="localExato">
        </label>

        <label>
          Responsável Atual
          <input id="responsavelAtual">
        </label>

        <label>
          Tipo de Responsável
          <input id="tipoResponsavel">
        </label>

        <label>
          Conservação
          <input id="conservacao">
        </label>

        <label>
          Situação
          <select id="situacaoPatrimonio">
            <option>No local</option>
            <option>Com responsável</option>
            <option>Locado / emprestado</option>
            <option>Em manutenção</option>
          </select>
        </label>

        <label>
          Última Conferência
          <input id="ultimaConferencia" type="date">
        </label>

        <label class="wide">
          Observações
          <textarea id="observacoesPatrimonio"></textarea>
        </label>
      </div>

      <div class="actions">
        <button
          type="button"
          class="secondary"
          data-close="modalPatrimonio"
        >
          Cancelar
        </button>

        <button class="primary" type="submit">
          Salvar patrimônio
        </button>
      </div>
    </form>
  </dialog>

  <dialog id="modalBaixa">
    <form id="formBaixa">
      <div class="modalhead">
        <div>
          <div class="eyebrow">GESTÃO DE BENS</div>
          <h2>Registrar baixa patrimonial</h2>
        </div>
        <button type="button" class="icon" data-close="modalBaixa">×</button>
      </div>
      <input type="hidden" id="baixaPatrimonioId">
      <p id="baixaBemDescricao" style="margin:12px 0;"></p>
      <div class="fields">
        <label>Data da baixa *
          <input id="dataBaixa" type="date" required>
        </label>
        <label>Responsável pela baixa *
          <input id="responsavelBaixa" maxlength="255" required>
        </label>
        <label class="wide">Motivo da baixa *
          <textarea id="motivoBaixa" required maxlength="5000"></textarea>
        </label>
      </div>
      <p style="font-size:.9em;">A baixa preserva o cadastro e as movimentações anteriores. Não é possível baixar bens com devolução pendente.</p>
      <div class="actions">
        <button type="button" class="secondary" data-close="modalBaixa">Cancelar</button>
        <button class="primary" type="submit">Confirmar baixa</button>
      </div>
    </form>
  </dialog>

  <dialog id="modalSaida">
    <form id="formSaida">
      <div class="modalhead">
        <div>
          <div class="eyebrow">MOVIMENTAÇÃO PATRIMONIAL</div>
          <h2 id="tituloSaida">Nova saída</h2>
        </div>

        <button
          type="button"
          class="icon"
          data-close="modalSaida"
        >×</button>
      </div>

      <input type="hidden" id="saidaId">

      <div class="fields">
        <label>
          Nº Registro
          <input id="numeroRegistro" readonly>
        </label>

        <label>
          Patrimônio cadastrado *
          <select id="saidaPatrimonio" required>
            <option value="">Selecione um patrimônio</option>
          </select>
        </label>

        <label>
          Nº Etiqueta
          <input id="saidaEtiqueta">
        </label>

        <label>
          Item *
          <input id="saidaItem" required>
        </label>

        <label>
          Responsável / Aluno *
          <input id="saidaResponsavel" required>
        </label>

        <label>
          Tipo
          <input id="saidaTipo">
        </label>

        <label>
          Contato
          <input id="saidaContato">
        </label>

        <label>
          Destino
          <input id="saidaDestino">
        </label>

        <label>
          Data de Saída
          <input id="dataSaida" type="date">
        </label>

        <label>
          Devolução Prevista
          <input id="devolucaoPrevista" type="date">
        </label>

        <label>
          Devolução Real
          <input id="devolucaoReal" type="date">
        </label>

        <label>
          Situação
          <select id="situacaoSaida">
            <option>Em aberto</option>
            <option>Devolvido</option>
            <option>Atrasado</option>
          </select>
        </label>

        <label class="wide">
          Condição na Devolução
          <input id="condicaoDevolucao">
        </label>

        <label class="wide">
          Observações
          <textarea id="observacoesSaida"></textarea>
        </label>
      </div>

      <div class="actions">
        <button
          type="button"
          class="secondary"
          data-close="modalSaida"
        >
          Cancelar
        </button>

        <button class="primary" type="submit">
          Salvar saída
        </button>
      </div>
    </form>
  </dialog>

  <script src="patrimonio-online.js?v=4"></script>
</body>
</html>