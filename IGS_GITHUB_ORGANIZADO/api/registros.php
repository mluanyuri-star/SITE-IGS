<?php
declare(strict_types=1);

ini_set('display_errors', '0');

ini_set('session.use_strict_mode','1');
ini_set('session.cookie_httponly','1');
ini_set('session.cookie_secure','1');
ini_set('session.cookie_samesite','Lax');
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function saida(int $http, array $dados): void {
    http_response_code($http);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (empty($_SESSION['usuario_id'])) {
    saida(401, ['erro' => 'Sessão expirada. Entre novamente.']);
}

$tipos = [
    'manutencoes' => ['local','pendencia','feito','responsavel','inicio','fim','status'],
    'patrimonios' => ['numero','etiqueta','categoria','item','marca','modelo','serie','aquisicao','valor','setor','local','responsavel','tipoResponsavel','conservacao','situacao','conferencia','observacoes'],
    'saidas' => ['numero','patrimonio_id','patrimonio','etiqueta','item','responsavel','tipo','contato','destino','dataSaida','prevista','data_devolucao_real','situacao','condicao','observacoes']
];

$tipo = $_GET['tipo'] ?? '';
if (!is_string($tipo) || !array_key_exists($tipo, $tipos)) {
    saida(400, ['erro' => 'Tipo de registro inválido.']);
}
$campos = $tipos[$tipo];
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET', 'POST'], true)) {
    saida(405, ['erro' => 'Método inválido.']);
}

if ($metodo === 'POST') {
    $token = $_SERVER['HTTP_X_IGS_CSRF'] ?? '';
    $esperado = $_SESSION['igs_csrf'] ?? '';
    if (!is_string($token) || !is_string($esperado) || $esperado === '' || !hash_equals($esperado, $token)) {
        saida(403, ['erro' => 'Sessão de segurança inválida. Recarregue a página.']);
    }
    $origem = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origem !== '' && parse_url($origem, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) {
        saida(403, ['erro' => 'Origem não autorizada.']);
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) {
        saida(413, ['erro' => 'Registro muito grande.']);
    }
    $corpo = json_decode(file_get_contents('php://input'), true);
    if (!is_array($corpo)) {
        saida(400, ['erro' => 'JSON inválido.']);
    }
}

try {
    require __DIR__ . '/../config/conexao.php';
    if ($metodo === 'GET') {
        $registros = $pdo->query("SELECT * FROM `$tipo` ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($registros as &$linha) {
            unset($linha['atualizado_em']);
            foreach ($linha as $chave => $valor) {
                if ($valor === null) $linha[$chave] = '';
            }
            if ($tipo === 'saidas') {
                $linha['real'] = $linha['data_devolucao_real'];
                unset($linha['data_devolucao_real']);
            }
        }
        unset($linha);
        saida(200, ['registros' => $registros]);
    }

    $acao = $corpo['acao'] ?? '';
    // A baixa e uma operacao administrativa independente da edicao comum.
    if ($tipo === 'patrimonios' && $acao === 'baixar') {
        $idBaixa = filter_var($corpo['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $dataBaixa = trim((string)($corpo['data_baixa'] ?? ''));
        $motivoBaixa = trim((string)($corpo['motivo_baixa'] ?? ''));
        $responsavelBaixa = trim((string)($corpo['responsavel_baixa'] ?? ''));
        if ($idBaixa === false || $idBaixa === null) saida(400, ['erro'=>'Patrimonio invalido.']);
        $dataValida = DateTimeImmutable::createFromFormat('!Y-m-d', $dataBaixa);
        if (!$dataValida || $dataValida->format('Y-m-d') !== $dataBaixa) saida(400, ['erro'=>'Informe uma data de baixa valida.']);
        if ($motivoBaixa === '' || $responsavelBaixa === '') saida(400, ['erro'=>'Informe o motivo e o responsavel pela baixa.']);
        if (mb_strlen($motivoBaixa, 'UTF-8') > 5000 || mb_strlen($responsavelBaixa, 'UTF-8') > 255) saida(400, ['erro'=>'Texto de baixa muito longo.']);

        $pdo->beginTransaction();
        $bemStmt = $pdo->prepare('SELECT `id`, `baixado` FROM `patrimonios` WHERE `id` = ? FOR UPDATE');
        $bemStmt->execute([$idBaixa]);
        $bem = $bemStmt->fetch(PDO::FETCH_ASSOC);
        if (!$bem) { $pdo->rollBack(); saida(404, ['erro'=>'Patrimonio nao encontrado.']); }
        if ((int)$bem['baixado'] === 1) { $pdo->rollBack(); saida(409, ['erro'=>'Este patrimonio ja esta baixado.']); }

        // Uma saida somente e finalizada quando ha devolucao real e status Devolvido.
        $pendentes = $pdo->prepare("SELECT COUNT(*) FROM `saidas` WHERE `patrimonio_id` = ? AND (`situacao` <> 'Devolvido' OR `data_devolucao_real` IS NULL)");
        $pendentes->execute([$idBaixa]);
        if ((int)$pendentes->fetchColumn() > 0) {
            $pdo->rollBack();
            saida(409, ['erro'=>'Este patrimonio possui saida sem devolucao concluida. Registre a devolucao antes da baixa.']);
        }
        $comando = $pdo->prepare("UPDATE `patrimonios` SET `baixado`=1, `data_baixa`=?, `motivo_baixa`=?, `responsavel_baixa`=?, `situacao`='Baixado' WHERE `id`=? AND `baixado`=0");
        $comando->execute([$dataBaixa, $motivoBaixa, $responsavelBaixa, $idBaixa]);
        $pdo->commit();
        saida(200, ['ok'=>true]);
    }
    if ($acao === 'excluir') {
        $id = filter_var($corpo['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            saida(400, ['erro' => 'ID inválido.']);
        }
        // Saídas registram histórico administrativo: manter por segurança.
        if ($tipo === 'saidas') {
            saida(409, ['erro' => 'Movimentações não podem ser excluídas. Registre a devolução ou solicite correção administrativa.']);
        }
        // Só excluir um patrimônio se não houver saídas vinculadas a seu ID.
        if ($tipo === 'patrimonios') {
            $historico = $pdo->prepare('SELECT COUNT(*) FROM `saidas` WHERE `patrimonio_id` = ?');
            $historico->execute([$id]);
            if ((int)$historico->fetchColumn() > 0) {
                saida(409, ['erro' => 'Este patrimônio possui movimentações e não pode ser excluído.']);
            }
            $baixa = $pdo->prepare('SELECT `baixado` FROM `patrimonios` WHERE `id` = ?');
            $baixa->execute([$id]);
            if ((int)$baixa->fetchColumn() === 1) saida(409, ['erro'=>'Patrimonio baixado nao pode ser excluido.']);
        }
        $cmd = $pdo->prepare("DELETE FROM `$tipo` WHERE id = ?");
        $cmd->execute([$id]);
        saida(200, ['ok' => true]);
    }

    if ($acao !== 'salvar' || !is_array($corpo['registro'] ?? null)) {
        saida(400, ['erro' => 'Operação inválida.']);
    }
    $registro = $corpo['registro'];
    if ($tipo === 'patrimonios') {
        if (($registro['situacao'] ?? '') === 'Baixado') {
            saida(400, ['erro'=>'Utilize o botao Registrar baixa para baixar um patrimonio.']);
        }
        $idRegistro = filter_var($registro['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($idRegistro !== false && $idRegistro !== null) {
            $consultaBaixa = $pdo->prepare('SELECT `baixado` FROM `patrimonios` WHERE `id` = ?');
            $consultaBaixa->execute([$idRegistro]);
            if ((int)$consultaBaixa->fetchColumn() === 1) {
                saida(409, ['erro'=>'Patrimonio baixado tem seu cadastro bloqueado para edicao comum.']);
            }
        }
    }
    if ($tipo === 'saidas') {
        $registro['data_devolucao_real'] = $registro['real'] ?? null;
        unset($registro['real']);

        // Nunca confiar no nome, número ou etiqueta enviados pelo navegador.
        $bemId = filter_var($registro['patrimonio_id'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);
        if ($bemId === false || $bemId === null) {
            saida(400, ['erro' => 'Selecione um patrimônio cadastrado para registrar a movimentação.']);
        }
        $buscaBem = $pdo->prepare('SELECT `id`, `numero`, `etiqueta`, `item`, `baixado` FROM `patrimonios` WHERE `id` = ? LIMIT 1');
        $buscaBem->execute([$bemId]);
        $bem = $buscaBem->fetch(PDO::FETCH_ASSOC);
        if (!$bem) {
            saida(400, ['erro' => 'Patrimônio não encontrado no banco de dados.']);
        }
        $idMovimentacao = filter_var($registro['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $consultaMov = $pdo->prepare('SELECT `patrimonio_id`, `situacao`, `data_devolucao_real` FROM `saidas` WHERE `id` = ?');
        $consultaMov->execute([$idMovimentacao ?: 0]);
        $movExistente = $consultaMov->fetch(PDO::FETCH_ASSOC);
        if ($movExistente && (string)$movExistente['patrimonio_id'] !== (string)$bemId) {
            saida(409, ['erro'=>'O patrimonio vinculado a uma movimentacao existente nao pode ser alterado.']);
        }
        if ((int)$bem['baixado'] === 1) {
            if (!$movExistente) saida(409, ['erro'=>'Patrimonio baixado nao pode receber novas saidas.']);
            if (($registro['situacao'] ?? '') !== 'Devolvido' || empty($registro['real'])) {
                saida(409, ['erro'=>'Movimentacao de patrimonio baixado deve permanecer devolvida.']);
            }
        }
        $registro['patrimonio_id'] = (int)$bem['id'];
        $registro['patrimonio'] = (string)$bem['numero'];
        $registro['etiqueta'] = (string)($bem['etiqueta'] ?? '');
        $registro['item'] = (string)$bem['item'];
    }
    $id = filter_var($registro['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false || $id === null) {
        saida(400, ['erro' => 'ID inválido.']);
    }
    foreach ($campos as $campo) {
        $valor = $registro[$campo] ?? null;
        if (is_array($valor) || is_object($valor)) {
            saida(400, ['erro' => 'Campo inválido.']);
        }
        if (is_string($valor) && mb_strlen($valor, 'UTF-8') > 5000) {
            saida(400, ['erro' => 'Campo muito longo.']);
        }
    }
    if ($tipo === 'manutencoes' && trim((string)($registro['local'] ?? '')) === '') {
        saida(400, ['erro' => 'Informe o local ou item.']);
    }
    if ($tipo === 'patrimonios' && trim((string)($registro['item'] ?? '')) === '') {
        saida(400, ['erro' => 'Informe o patrimônio.']);
    }
    if ($tipo !== 'manutencoes' && (int)($registro['numero'] ?? 0) < 1) {
        saida(400, ['erro' => 'Número inválido.']);
    }
    $datas = $tipo === 'manutencoes'
        ? ['inicio','fim']
        : ($tipo === 'patrimonios' ? ['aquisicao','conferencia'] : ['dataSaida','prevista','data_devolucao_real']);
    foreach ($datas as $campo) {
        $valor = $registro[$campo] ?? null;
        if ($valor !== null && $valor !== '') {
            $data = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$valor);
            if (!$data || $data->format('Y-m-d') !== (string)$valor) {
                saida(400, ['erro' => 'Data inválida.']);
            }
        }
    }
    $valores = [];
    foreach ($campos as $campo) {
        $valor = $registro[$campo] ?? null;
        if ($valor === '') {
            $valor = in_array($campo, $datas, true) || $campo === 'valor' ? null : '';
        }
        $valores[] = $valor;
    }
    $colunas = implode(',', array_map(fn($c) => "`$c`", $campos));
    $lugares = implode(',', array_fill(0, count($campos), '?'));
    $updates = implode(',', array_map(fn($c) => "`$c`=VALUES(`$c`)", $campos));
    $sql = "INSERT INTO `$tipo` (`id`,$colunas) VALUES (?,$lugares) ON DUPLICATE KEY UPDATE $updates";
    $cmd = $pdo->prepare($sql);
    $cmd->execute(array_merge([$id], $valores));
    saida(200, ['ok' => true]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('IGS API: ' . $e->getMessage());
    saida(500, ['erro' => 'Erro no servidor. Nenhuma confirmação de gravação.']);
}
