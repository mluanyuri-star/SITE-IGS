<?php
declare(strict_types=1);

ini_set('display_errors', '0');

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_samesite', 'Lax');

session_start();

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

require __DIR__ . '/../config/conexao.php';

$mensagem = '';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        exit('Solicitação inválida. Atualize a página e tente novamente.');
    }

    $usuario = $_POST['usuario'] ?? '';
    $senha = $_POST['senha'] ?? '';

    try {
        $stmt = $pdo->prepare(
            'SELECT id, nome, senha_hash, perfil
             FROM usuarios
             WHERE usuario = ? AND ativo = 1
             LIMIT 1'
        );

        $stmt->execute([$usuario]);
        $conta = $stmt->fetch();

        if ($conta && password_verify($senha, $conta['senha_hash'])) {
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $conta['id'];
            $_SESSION['usuario_nome'] = $conta['nome'];
            $_SESSION['perfil'] = $conta['perfil'];

            header('Location: /index.php');
            exit;
        }

        $mensagem = 'Usuário ou senha incorretos.';
    } catch (Throwable $e) {
        error_log('IGS login: ' . $e->getMessage());
        $mensagem = 'Não foi possível autenticar. Tente novamente.';
    }
}

function escaparLogin(string $valor): string {
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Acesso ao sistema | Instituto Germinando</title>
    <style>
      * { box-sizing: border-box; }
      html, body { margin: 0; min-height: 100%; }
      body { min-height: 100vh; min-height: 100dvh; background: #edf3f1; color: #22352e; font-family: Arial, Helvetica, sans-serif; display: flex; align-items: center; justify-content: center; padding: 24px 16px; }
      .card { width: 100%; max-width: 430px; background: #fff; border: 1px solid #dbe5de; border-radius: 16px; box-shadow: 0 14px 40px rgba(32,61,42,.12); padding: 32px; position: relative; z-index: 1; }
      .brand { text-align: center; }
      .brand img { display: block; width: 145px; max-width: 100%; height: 95px; object-fit: contain; margin: 0 auto 16px; }
      .eyebrow { margin: 0 0 8px; color: #55832e; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
      h1 { font-size: 25px; margin: 0 0 10px; line-height: 1.2; }
      .subtitle { color: #66756c; font-size: 14px; line-height: 1.5; margin: 0; }
      form { margin-top: 28px; }
      .field { margin-bottom: 18px; }
      label { display: block; font-size: 14px; font-weight: bold; margin-bottom: 7px; }
      input[type=text], input[type=password] { display: block; width: 100%; padding: 12px; border: 1px solid #bdcec3; border-radius: 8px; background: white; color: #22352e; font-size: 16px; }
      input:focus { outline: 2px solid #81a96c; outline-offset: 1px; }
      button, .access-link { display: block; width: 100%; padding: 13px; background: #427e37; border: 0; border-radius: 8px; color: white; font-size: 16px; font-weight: bold; text-align: center; text-decoration: none; cursor: pointer; }
      button:hover, .access-link:hover { background: #31642b; }
      .error { padding: 12px; border: 1px solid #f1c3c3; background: #fff3f3; color: #922; border-radius: 8px; font-size: 14px; }
      .welcome { text-align: center; margin: 25px 0 18px; }
      .footer { border-top: 1px solid #e8ede8; padding-top: 18px; margin: 24px 0 0; color: #738076; text-align: center; font-size: 12px; }
      @media(max-width: 460px) { .card { padding: 24px 20px; } }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">
            <img src="/logo-igs.png" alt="Logo do Instituto Germinando">
            <p class="eyebrow">Instituto Germinando</p>
            <h1>Sistema de gestão interna</h1>
            <p class="subtitle">Controle de manutenções, patrimônios e movimentações.</p>
        </div>

        <?php if (!empty($_SESSION['usuario_id'])): ?>
            <p class="welcome">Sessão ativa: <strong><?= escaparLogin((string)($_SESSION['usuario_nome'] ?? 'Usuário')) ?></strong></p>
            <a class="access-link" href="/index.php">Acessar o sistema</a>
        <?php else: ?>
            <form method="post" autocomplete="on">
                <input type="hidden" name="csrf" value="<?= escaparLogin((string)$_SESSION['csrf']) ?>">
                <?php if ($mensagem !== ''): ?>
                    <p class="error" role="alert"><?= escaparLogin($mensagem) ?></p>
                <?php endif; ?>
                <div class="field">
                    <label for="usuario">Usuário</label>
                    <input id="usuario" type="text" name="usuario" maxlength="150" required autocomplete="username" autofocus>
                </div>
                <div class="field">
                    <label for="senha">Senha</label>
                    <input id="senha" type="password" name="senha" required autocomplete="current-password">
                </div>
                <button type="submit">Entrar no sistema</button>
            </form>
        <?php endif; ?>
        <p class="footer">Acesso restrito à equipe autorizada · Instituto Germinando</p>
    </main>
</body>
</html>
