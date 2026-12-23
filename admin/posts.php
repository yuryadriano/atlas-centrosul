<?php
/**
 * Atlas Centro Sul — CRUD de Posts (Blog & Notícias)
 */
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';
protegerRota();

$pdo   = getDB();
$flash = obterFlash();

// Ações via POST com CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarCSRFPost()) {
        flashMensagem('danger', 'Pedido inválido (sessão expirada). Tente novamente.');
        header('Location: ' . base_path() . '/admin/posts.php');
        exit;
    }
    $acao   = $_POST['acao'] ?? '';
    $postId = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($postId > 0 && $acao === 'eliminar') {
        $stmtImg = $pdo->prepare("SELECT imagem_destaque FROM posts WHERE id = :id LIMIT 1");
        $stmtImg->execute([':id' => $postId]);
        $row = $stmtImg->fetch();
        $pdo->prepare("DELETE FROM posts WHERE id = :id")->execute([':id' => $postId]);
        if ($row && !empty($row['imagem_destaque'])) {
            apagarUpload($row['imagem_destaque']);
        }
        flashMensagem('success', 'Post eliminado com sucesso.');
    } elseif ($postId > 0 && $acao === 'toggle') {
        $pdo->prepare("UPDATE posts SET publicado = NOT publicado WHERE id = :id")->execute([':id' => $postId]);
        flashMensagem('success', 'Estado de publicação atualizado.');
    }
    header('Location: ' . base_path() . '/admin/posts.php');
    exit;
}

// Paginação
$porPagina    = 10;
$paginaActual = max(1, (int)($_GET['p'] ?? 1));
$search       = sanitizar($_GET['q'] ?? '');
$categoria    = sanitizar($_GET['cat'] ?? '');

$where  = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (titulo LIKE :q OR resumo LIKE :q2)";
    $params[':q']  = "%$search%";
    $params[':q2'] = "%$search%";
}
if ($categoria) {
    $where .= " AND categoria = :cat";
    $params[':cat'] = $categoria;
}

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM posts $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pag   = paginar($total, $porPagina, $paginaActual);

$params[':limit']  = $porPagina;
$params[':offset'] = $pag['offset'];
$stmt = $pdo->prepare("SELECT * FROM posts $where ORDER BY criado_em DESC LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$posts = $stmt->fetchAll();

$categorias = ['energia-industria','saude-bem-estar','agronegocio','comercio-investimentos','geral'];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog & Notícias — Atlas Centro Sul Admin</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(imagemSite('img_logo', '/assets/img/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetUrl('/assets/css/admin.css') ?>">
</head>
<body>
<?php include __DIR__ . '/_sidebar.php'; ?>
<div class="main-wrapper">
    <header class="topbar">
        <div class="topbar-title">Blog & Notícias</div>
        <div class="topbar-right">
            <a href="<?= base_path() ?>/admin/post_form.php" class="btn btn-primary btn-sm">+ Novo Post</a>
        </div>
    </header>

    <main class="content">
        <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['tipo']) ?>"><?= htmlspecialchars($flash['mensagem']) ?></div>
        <?php endif; ?>

        <!-- Filtros -->
        <form method="GET" action="" class="filter-bar">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" name="q" placeholder="Pesquisar posts..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="cat" class="form-control filter-select">
                <option value="">Todas as categorias</option>
                <?php foreach ($categorias as $cat): ?>
                <option value="<?= $cat ?>" <?= $categoria === $cat ? 'selected' : '' ?>>
                    <?= htmlspecialchars(labelCategoria($cat)) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline">Filtrar</button>
            <?php if ($search || $categoria): ?>
            <a href="<?= base_path() ?>/admin/posts.php" class="btn btn-outline">Limpar</a>
            <?php endif; ?>
        </form>

        <div class="card">
            <div class="card-header">
                <h2>📝 Posts (<?= $total ?>)</h2>
            </div>

            <?php if (empty($posts)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>Sem posts</h3>
                <p>Crie o primeiro artigo para aparecer no site.</p>
                <a href="<?= base_path() ?>/admin/post_form.php" class="btn btn-primary" style="margin-top:16px;">+ Criar Post</a>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Categoria</th>
                            <th>Estado</th>
                            <th>Data</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td style="max-width:300px;">
                                <div style="font-weight:600;color:var(--navy);">
                                    <?= htmlspecialchars(truncar($post['titulo'], 60)) ?>
                                </div>
                                <?php if ($post['resumo']): ?>
                                <div style="font-size:12px;color:var(--gray-500);margin-top:2px;">
                                    <?= htmlspecialchars(truncar($post['resumo'], 70)) ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-navy"><?= htmlspecialchars(labelCategoria($post['categoria'])) ?></span>
                            </td>
                            <td>
                                <form method="POST" action="" style="display:inline;">
                                    <?= campoCSRF() ?>
                                    <input type="hidden" name="acao" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
                                    <button type="submit" title="Clique para alternar" style="background:none;border:none;cursor:pointer;padding:0;">
                                        <?php if ($post['publicado']): ?>
                                            <span class="badge badge-success">✓ Publicado</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">○ Rascunho</span>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            </td>
                            <td style="font-size:13px;color:var(--gray-500);white-space:nowrap;">
                                <?= formatarData($post['criado_em']) ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <a href="<?= base_path() ?>/admin/post_form.php?id=<?= $post['id'] ?>" class="btn btn-outline btn-sm">✏️ Editar</a>
                                    <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Eliminar este post permanentemente?')">
                                        <?= campoCSRF() ?>
                                        <input type="hidden" name="acao" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" aria-label="Eliminar">🗑️</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginação -->
            <?php if ($pag['total_paginas'] > 1): ?>
            <div style="padding:16px;border-top:1px solid var(--gray-100);">
                <div class="pagination">
                    <?php if ($pag['tem_anterior']): ?>
                        <a href="?p=<?= $paginaActual - 1 ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($categoria) ?>">← Anterior</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $pag['total_paginas']; $i++): ?>
                        <?php if ($i === $paginaActual): ?>
                            <span class="ativo"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?p=<?= $i ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($categoria) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($pag['tem_proximo']): ?>
                        <a href="?p=<?= $paginaActual + 1 ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($categoria) ?>">Próximo →</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
