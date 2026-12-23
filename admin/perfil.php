<?php
/**
 * Atlas Centro Sul — Perfil do Utilizador
 */
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';
protegerRota();

$pdo   = getDB();
$flash = obterFlash();
$erros = [];

$userSession = utilizadorActual();
$userId      = $userSession['id'];

// Carregar dados frescos do utilizador na BD
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $userId]);
$usuario = $stmt->fetch();

if (!$usuario) {
    logout();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarCSRFPost()) {
        $erros[] = 'Pedido inválido (sessão expirada). Recarregue a página e tente novamente.';
    } else {
        $nome           = sanitizar($_POST['nome'] ?? '');
        $email          = sanitizar($_POST['email'] ?? '');
        $senhaAtual     = $_POST['senha_atual'] ?? '';
        $novaSenha      = $_POST['nova_senha'] ?? '';
        $confirmarSenha = $_POST['confirmar_senha'] ?? '';

        if (empty($nome)) {
            $erros[] = 'O campo nome é obrigatório.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Indique um e-mail válido.';
        }

        // Verificar se o e-mail já está em uso por outro utilizador
        $checkEmail = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email AND id != :id LIMIT 1");
        $checkEmail->execute([':email' => $email, ':id' => $userId]);
        if ($checkEmail->fetch()) {
            $erros[] = 'O e-mail indicado já está a ser utilizado por outra conta.';
        }

        // Se quiser alterar a senha
        $alterarSenha = false;
        if (!empty($novaSenha) || !empty($senhaAtual) || !empty($confirmarSenha)) {
            if (empty($senhaAtual)) {
                $erros[] = 'Para alterar a senha, deve introduzir a sua senha atual.';
            } elseif (!password_verify($senhaAtual, $usuario['senha'])) {
                $erros[] = 'A senha atual introduzida está incorreta.';
            }

            if (strlen($novaSenha) < 8) {
                $erros[] = 'A nova senha deve conter pelo menos 8 caracteres.';
            }
            if ($novaSenha !== $confirmarSenha) {
                $erros[] = 'A confirmação da nova senha não coincide.';
            }
            $alterarSenha = true;
        }

        if (empty($erros)) {
            if ($alterarSenha) {
                $hashSenha = password_hash($novaSenha, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE usuarios SET nome = :nome, email = :email, senha = :senha WHERE id = :id");
                $update->execute([
                    ':nome'  => $nome,
                    ':email' => $email,
                    ':senha' => $hashSenha,
                    ':id'    => $userId,
                ]);
            } else {
                $update = $pdo->prepare("UPDATE usuarios SET nome = :nome, email = :email WHERE id = :id");
                $update->execute([
                    ':nome'  => $nome,
                    ':email' => $email,
                    ':id'    => $userId,
                ]);
            }

            $_SESSION['atlas_user_nome']  = $nome;
            $_SESSION['atlas_user_email'] = $email;

            flashMensagem('success', 'Perfil atualizado com sucesso!');
            header('Location: ' . base_path() . '/admin/perfil.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil — Atlas Centro Sul Admin</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(imagemSite('img_logo', '/assets/img/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetUrl('/assets/css/admin.css') ?>">
</head>
<body>
<?php include __DIR__ . '/_sidebar.php'; ?>
<div class="main-wrapper">
    <header class="topbar">
        <div class="topbar-title">👤 Meu Perfil</div>
        <div class="topbar-right">
            <a href="<?= url('/') ?>" target="_blank" class="btn btn-outline btn-sm hide-mobile">🌐 Ver Site</a>
            <div class="topbar-user">
                <div class="topbar-avatar"><?= htmlspecialchars(inicialNome($usuario['nome'])) ?></div>
                <span><?= htmlspecialchars($usuario['nome']) ?></span>
            </div>
        </div>
    </header>
    <main class="content">
        <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['tipo']) ?>"><?= htmlspecialchars($flash['mensagem']) ?></div>
        <?php endif; ?>

        <?php if (!empty($erros)): ?>
        <div class="alert alert-danger">
            <ul style="padding-left: 20px; margin: 0;">
                <?php foreach ($erros as $erro): ?>
                <li><?= htmlspecialchars($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="card" style="max-width: 640px;">
            <div class="card-header">
                <h2>👤 Dados da Conta</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= campoCSRF() ?>

                    <div style="margin-bottom: 24px;">
                        <h3 style="color: var(--navy); font-size: 15px; margin-bottom: 16px; border-bottom: 1px solid var(--gray-200); padding-bottom: 8px;">Informações Básicas</h3>
                        <div class="form-group">
                            <label for="nome">Nome Completo</label>
                            <input type="text" id="nome" name="nome" class="form-control" value="<?= htmlspecialchars($_POST['nome'] ?? $usuario['nome']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">E-mail do Administrador</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? $usuario['email']) ?>" required>
                        </div>
                    </div>

                    <div style="margin-bottom: 24px;">
                        <h3 style="color: var(--navy); font-size: 15px; margin-bottom: 16px; border-bottom: 1px solid var(--gray-200); padding-bottom: 8px;">Alterar Senha <span style="font-weight: 400; font-size: 12px; color: var(--gray-500);">(deixe em branco se não quiser alterar)</span></h3>
                        <div class="form-group">
                            <label for="senha_atual">Senha Atual</label>
                            <input type="password" id="senha_atual" name="senha_atual" class="form-control" placeholder="Introduza a sua senha atual" autocomplete="current-password">
                        </div>

                        <div class="form-group">
                            <label for="nova_senha">Nova Senha</label>
                            <input type="password" id="nova_senha" name="nova_senha" class="form-control" placeholder="Mínimo de 8 caracteres" autocomplete="new-password">
                        </div>

                        <div class="form-group">
                            <label for="confirmar_senha">Confirmar Nova Senha</label>
                            <input type="password" id="confirmar_senha" name="confirmar_senha" class="form-control" placeholder="Confirme a nova senha" autocomplete="new-password">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 28px;">
                            💾 Guardar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
</body>
</html>
