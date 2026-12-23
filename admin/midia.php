<?php
/**
 * Atlas Centro Sul — Gestão de Multimédia (Fotos & Vídeos)
 */
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';
protegerRota();

$pdo   = getDB();
limparMidiaExemplo();
$flash = obterFlash();

// Eliminar via POST com CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'eliminar') {
    if (!verificarCSRFPost()) {
        flashMensagem('danger', 'Pedido inválido (sessão expirada). Tente novamente.');
    } else {
        $idDel = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($idDel > 0) {
            $stmtItem = $pdo->prepare("SELECT tipo, url_ou_caminho FROM midia WHERE id = :id LIMIT 1");
            $stmtItem->execute([':id' => $idDel]);
            $itemDel = $stmtItem->fetch();
            $pdo->prepare("DELETE FROM midia WHERE id = :id")->execute([':id' => $idDel]);
            if ($itemDel && $itemDel['tipo'] === 'foto' && !empty($itemDel['url_ou_caminho'])) {
                apagarUpload($itemDel['url_ou_caminho']);
            }
            flashMensagem('success', 'Item de multimédia eliminado.');
        }
    }
    header('Location: ' . base_path() . '/admin/midia.php');
    exit;
}

// Totais reais por tipo
$totalTodos  = (int)$pdo->query("SELECT COUNT(*) FROM midia")->fetchColumn();
$totalFotos  = (int)$pdo->query("SELECT COUNT(*) FROM midia WHERE tipo = 'foto'")->fetchColumn();
$totalVideos = (int)$pdo->query("SELECT COUNT(*) FROM midia WHERE tipo = 'video'")->fetchColumn();

$filtroTipo = sanitizar($_GET['tipo'] ?? '');
if (!in_array($filtroTipo, ['foto', 'video'], true)) {
    $filtroTipo = '';
}
$where  = $filtroTipo ? "WHERE tipo = :tipo" : "WHERE 1=1";
$params = $filtroTipo ? [':tipo' => $filtroTipo] : [];

$totalFiltered = $filtroTipo === 'foto' ? $totalFotos : ($filtroTipo === 'video' ? $totalVideos : $totalTodos);

$porPagina    = 12;
$paginaActual = max(1, (int)($_GET['p'] ?? 1));
$pag          = paginar($totalFiltered, $porPagina, $paginaActual);

$params[':limit']  = $porPagina;
$params[':offset'] = $pag['offset'];
$stmt = $pdo->prepare("SELECT * FROM midia $where ORDER BY destaque DESC, criado_em DESC LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multimédia — Atlas Centro Sul Admin</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(imagemSite('img_logo', '/assets/img/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetUrl('/assets/css/admin.css') ?>">
</head>
<body>
<?php include __DIR__ . '/_sidebar.php'; ?>
<div class="main-wrapper">
    <header class="topbar">
        <div class="topbar-title">Multimédia</div>
        <div class="topbar-right">
            <a href="<?= base_path() ?>/admin/midia_form.php" class="btn btn-primary btn-sm">+ Adicionar</a>
        </div>
    </header>

    <main class="content">
        <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['tipo']) ?>"><?= htmlspecialchars($flash['mensagem']) ?></div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="filter-bar">
            <a href="<?= base_path() ?>/admin/midia.php" class="btn <?= !$filtroTipo ? 'btn-primary' : 'btn-outline' ?>">Todos (<?= $totalTodos ?>)</a>
            <a href="<?= base_path() ?>/admin/midia.php?tipo=foto" class="btn <?= $filtroTipo === 'foto' ? 'btn-primary' : 'btn-outline' ?>">📷 Fotos (<?= $totalFotos ?>)</a>
            <a href="<?= base_path() ?>/admin/midia.php?tipo=video" class="btn <?= $filtroTipo === 'video' ? 'btn-primary' : 'btn-outline' ?>">🎥 Vídeos (<?= $totalVideos ?>)</a>
        </div>

        <?php if (empty($items)): ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-icon">🖼️</div>
                <h3>Sem multimédia ainda</h3>
                <p>Adicione fotos ou vídeos para enriquecer o site.</p>
                <a href="<?= base_path() ?>/admin/midia_form.php" class="btn btn-primary" style="margin-top:16px;">+ Adicionar Média</a>
            </div>
        </div>
        <?php else: ?>

        <!-- Grid de Multimédia -->
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;">
            <?php foreach ($items as $item): ?>
            <div class="card" style="overflow:hidden;">
                <!-- Preview -->
                <div style="height:170px;background:var(--navy-dark);position:relative;overflow:hidden;">
                    <?php if ($item['tipo'] === 'foto'): ?>
                        <img src="<?= htmlspecialchars(url($item['url_ou_caminho'])) ?>" alt="<?= htmlspecialchars($item['titulo']) ?>"
                             style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <?php $thumb = youtubeThumbnail($item['url_ou_caminho']); ?>
                        <?php if ($thumb): ?>
                            <img src="<?= htmlspecialchars($thumb) ?>" alt="<?= htmlspecialchars($item['titulo']) ?>"
                                 style="width:100%;height:100%;object-fit:cover;opacity:.85;">
                        <?php endif; ?>
                        <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,26,53,.35);">
                            <span style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,.92);color:var(--navy);display:flex;align-items:center;justify-content:center;font-size:16px;padding-left:3px;box-shadow:0 6px 20px rgba(0,0,0,.3);">▶</span>
                        </div>
                    <?php endif; ?>
                    <div style="position:absolute;top:8px;right:8px;">
                        <span class="badge <?= $item['tipo'] === 'foto' ? 'badge-info' : 'badge-gold' ?>" style="background:rgba(255,255,255,.92);">
                            <?= $item['tipo'] === 'foto' ? '📷 Foto' : '🎥 Vídeo' ?>
                        </span>
                    </div>
                    <?php if ($item['destaque']): ?>
                    <div style="position:absolute;top:8px;left:8px;">
                        <span class="badge badge-gold" style="background:var(--gold);color:var(--navy-dark);">⭐ Destaque</span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Info -->
                <div style="padding:16px;">
                    <h3 style="font-size:14px;font-weight:700;color:var(--navy);margin-bottom:4px;line-height:1.3;">
                        <?= htmlspecialchars(truncar($item['titulo'], 50)) ?>
                    </h3>
                    <p style="font-size:12px;color:var(--gray-500);margin-bottom:4px;">
                        <?= htmlspecialchars(labelCategoria($item['categoria'])) ?> · <?= formatarData($item['criado_em']) ?>
                    </p>
                    <?php if ($item['descricao']): ?>
                    <p style="font-size:12px;color:var(--gray-700);margin-bottom:12px;">
                        <?= htmlspecialchars(truncar($item['descricao'], 60)) ?>
                    </p>
                    <?php else: ?>
                    <div style="margin-bottom:12px;"></div>
                    <?php endif; ?>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <a href="<?= base_path() ?>/admin/midia_form.php?id=<?= $item['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;justify-content:center;">✏️ Editar</a>
                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Eliminar este item?')">
                            <?= campoCSRF() ?>
                            <input type="hidden" name="acao" value="eliminar">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" aria-label="Eliminar">🗑️</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Paginação -->
        <?php if ($pag['total_paginas'] > 1): ?>
        <div class="pagination" style="margin-top:28px;">
            <?php if ($pag['tem_anterior']): ?>
                <a href="?p=<?= $paginaActual - 1 ?>&tipo=<?= urlencode($filtroTipo) ?>">← Anterior</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $pag['total_paginas']; $i++): ?>
                <?php if ($i === $paginaActual): ?>
                    <span class="ativo"><?= $i ?></span>
                <?php else: ?>
                    <a href="?p=<?= $i ?>&tipo=<?= urlencode($filtroTipo) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($pag['tem_proximo']): ?>
                <a href="?p=<?= $paginaActual + 1 ?>&tipo=<?= urlencode($filtroTipo) ?>">Próximo →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
