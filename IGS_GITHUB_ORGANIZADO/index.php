<?php
require __DIR__ . "/api/proteger.php";
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manutenções | Instituto Germinando Sons</title>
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

      <a class="nav active" href="index.php">
        ▦ &nbsp; Manutenções
      </a>

      <a class="nav" href="patrimonio.php">
        ▣ &nbsp; Patrimônio
      </a>

      <div class="asidefoot">
        Controle administrativo do IGS<br>
        <span>Dados locais neste navegador (sincronização pendente)</span>
      </div>
      <form method="post" action="/api/logout.php" style="margin: 12px;">
        <button type="submit" style="cursor:pointer;padding:8px 12px;">Sair da conta</button>
      </form>
    </aside>

    <main>
      <header>
        <div>
          <div class="eyebrow">OPERAÇÕES / MANUTENÇÃO</div>
          <h1>Controle de manutenção</h1>
          <p>Acompanhe serviços, responsáveis e prazos dos espaços do instituto.</p>
        </div>

        <button class="primary" id="novo">
          ＋ Nova manutenção
        </button>
      </header>

      <section class="metrics">
        <div class="metric">
          <span>Total de registros</span>
          <strong id="total">0</strong>
          <small>Serviços cadastrados</small>
        </div>

        <div class="metric">
          <span>Pendentes</span>
          <strong id="pendentes">0</strong>
          <small>Aguardando execução</small>
        </div>

        <div class="metric">
          <span>Em andamento</span>
          <strong id="andamento">0</strong>
          <small>Serviços iniciados</small>
        </div>

        <div class="metric">
          <span>Concluídas</span>
          <strong id="concluidas">0</strong>
          <small>Serviços finalizados</small>
        </div>
      </section>

      <section class="panel">
        <div class="panelhead">
          <div>
            <h2>Registros</h2>
            <p>Base inicial: planilha MANUTENÇÃO.xlsx</p>
          </div>

          <button class="secondary" id="exportar">
            ↓ Exportar CSV
          </button>
        </div>

        <div class="tools">
          <label class="search">
            <span>⌕</span>
            <input
              id="busca"
              placeholder="Buscar local, serviço ou responsável..."
              aria-label="Buscar registros"
            >
          </label>

          <select id="filtro" aria-label="Filtrar por situação">
            <option value="">Todas as situações</option>
            <option>Pendente</option>
            <option>Em andamento</option>
            <option>Concluída</option>
          </select>
        </div>

        <div class="tablewrap">
          <table>
            <thead>
              <tr>
                <th>LOCAL / ITEM</th>
                <th>SERVIÇO PENDENTE</th>
                <th>O QUE FOI FEITO</th>
                <th>RESPONSÁVEL</th>
                <th>INÍCIO</th>
                <th>FINALIZAÇÃO</th>
                <th>SITUAÇÃO</th>
                <th>AÇÕES</th>
              </tr>
            </thead>

            <tbody id="linhas"></tbody>
          </table>
        </div>

        <div class="bottom" id="contagem"></div>
      </section>

      <footer>
        Instituto Germinando Sons · Sistema de gestão interna
      </footer>
    </main>
  </div>

  <dialog id="modal">
    <form id="form">
      <div class="modalhead">
        <div>
          <div class="eyebrow">REGISTRO DE SERVIÇO</div>
          <h2 id="tituloModal">Nova manutenção</h2>
        </div>

        <button type="button" class="icon" id="fechar">×</button>
      </div>

      <input type="hidden" id="id">

      <div class="fields">
        <label class="wide">
          Local ou item *
          <input
            id="local"
            required
            maxlength="180"
            placeholder="Ex.: Sala de música"
          >
        </label>

        <label class="wide">
          Serviço pendente / descrição
          <textarea
            id="pendencia"
            rows="2"
            placeholder="O que precisa ser feito?"
          ></textarea>
        </label>

        <label class="wide">
          O que foi feito
          <textarea
            id="feito"
            rows="2"
            placeholder="Descreva o serviço realizado"
          ></textarea>
        </label>

        <label class="wide">
          Responsável
          <input
            id="responsavel"
            placeholder="Nome da pessoa ou equipe"
          >
        </label>

        <label>
          Data de início
          <input id="inicio" type="date">
        </label>

        <label>
          Data de finalização
          <input id="fim" type="date">
        </label>

        <label class="wide">
          Situação
          <select id="status">
            <option>Pendente</option>
            <option>Em andamento</option>
            <option>Concluída</option>
          </select>
        </label>
      </div>

      <div class="actions">
        <button type="button" class="secondary" id="cancelar">
          Cancelar
        </button>

        <button class="primary" type="submit">
          Salvar registro
        </button>
      </div>
    </form>
  </dialog>

  <script src="dados.js"></script>
  <script src="app-online.js?v=1"></script>
</body>
</html>