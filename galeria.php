<?php
require_once __DIR__ . '/app/helpers.php';
$pageTitle = 'Galeria';
$metaDesc  = 'Galeria de fotos e vídeos dos projetos e atividades da ' . config('site_nome', 'Atlas Centro Sul') . '.';
$navSolid  = true;
$pdo       = getDB();
limparMidiaExemplo();

$filtroTipo = sanitizar($_GET['tipo'] ?? '');
if (!in_array($filtroTipo, ['foto', 'video'], true)) $filtroTipo = '';

$categorias = ['energia-industria','saude-bem-estar','agronegocio','comercio-investimentos','geral'];
$filtroCat  = sanitizar($_GET['cat'] ?? '');
if (!in_array($filtroCat, $categorias, true)) $filtroCat = '';

$paginaActual = max(1, (int)($_GET['p'] ?? 1));
$porPagina    = 12;

// Verificar globalmente se existem ambos os tipos (fotos e vídeos)
$globalFotos  = (int)$pdo->query("SELECT COUNT(*) FROM midia WHERE tipo = 'foto'")->fetchColumn();
$globalVideos = (int)$pdo->query("SELECT COUNT(*) FROM midia WHERE tipo = 'video'")->fetchColumn();
$hasFotos     = $globalFotos > 0;
$hasVideos    = $globalVideos > 0;
$mostrarAbas  = $hasFotos && $hasVideos;

// Contagem filtrada
$where  = "WHERE 1=1";
$params = [];
if ($filtroCat) {
    $where .= " AND categoria = :cat";
    $params[':cat'] = $filtroCat;
}
if ($filtroTipo) {
    $where .= " AND tipo = :tipo";
    $params[':tipo'] = $filtroTipo;
}

$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM midia $where");
$stmtTotal->execute($params);
$total = (int)$stmtTotal->fetchColumn();
$pag   = paginar($total, $porPagina, $paginaActual);

$params[':limit']  = $porPagina;
$params[':offset'] = $pag['offset'];
$stmt = $pdo->prepare("SELECT * FROM midia $where ORDER BY destaque DESC, criado_em DESC LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$items = $stmt->fetchAll();

// Helper local para montar URLs preservando os filtros
$galeriaUrl = function(string $tipo, string $cat, int $p = 1): string {
    $q = [];
    if ($tipo !== '') $q['tipo'] = $tipo;
    if ($cat  !== '') $q['cat']  = $cat;
    if ($p > 1)       $q['p']    = $p;
    return url('/galeria' . ($q ? '?' . http_build_query($q) : ''));
};
?>
<?php include __DIR__ . '/partials/_header.php'; ?>
<div style="padding-top:var(--nav-h);">

<section class="page-hero">
    <div class="container page-hero-content">
        <div class="breadcrumb"><a href="<?= url('/') ?>">Início</a> <span>/</span> Galeria</div>
        <h1 style="color:var(--white);font-weight:900;">Galeria Multimédia</h1>
        <p style="color:rgba(255,255,255,.75);font-size:16px;margin-top:8px;max-width:540px;">Explore os nossos projetos, operações e iniciativas em <?= htmlspecialchars(config('pais', 'Angola')) ?>.</p>
    </div>
</section>

<section class="section section-light">
    <div class="container">
        <!-- Barra minimalista de 1 linha -->
        <div class="gallery-toolbar">
            <div class="gallery-toolbar-left">
                <?php if ($mostrarAbas): ?>
                <div class="gallery-type-tabs" role="tablist" aria-label="Filtrar por tipo de média">
                    <a href="<?= htmlspecialchars($galeriaUrl('', $filtroCat)) ?>" class="type-tab <?= !$filtroTipo ? 'active' : '' ?>">Tudo</a>
                    <a href="<?= htmlspecialchars($galeriaUrl('foto', $filtroCat)) ?>" class="type-tab <?= $filtroTipo === 'foto' ? 'active' : '' ?>">Fotos</a>
                    <a href="<?= htmlspecialchars($galeriaUrl('video', $filtroCat)) ?>" class="type-tab <?= $filtroTipo === 'video' ? 'active' : '' ?>">Vídeos</a>
                </div>
                <?php else: ?>
                <span class="gallery-count-label">
                    <strong><?= $hasVideos && !$hasFotos ? 'Galeria de Vídeos' : 'Galeria de Fotos' ?></strong>
                    · <?= $total ?> <?= $total === 1 ? 'item' : 'itens' ?>
                </span>
                <?php endif; ?>
            </div>

            <div class="gallery-toolbar-right">
                <form method="GET" action="<?= url('/galeria') ?>" class="gallery-filter-form">
                    <?php if ($filtroTipo): ?>
                        <input type="hidden" name="tipo" value="<?= htmlspecialchars($filtroTipo) ?>">
                    <?php endif; ?>
                    <select name="cat" class="gallery-sector-select" aria-label="Filtrar por setor" onchange="this.form.submit()">
                        <option value="">Todos os setores</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $filtroCat === $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars(labelCategoria($cat)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php if ($filtroTipo || $filtroCat): ?>
                    <a href="<?= url('/galeria') ?>" class="gallery-clear-link">Limpar</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($items)): ?>
        <div class="gallery-empty">
            <div style="font-size:52px;margin-bottom:14px;">🖼️</div>
            <h3 style="color:var(--navy);margin-bottom:8px;font-weight:700;">Nenhum conteúdo encontrado</h3>
            <p style="margin-bottom:20px;">Não há itens que correspondam aos filtros selecionados.</p>
            <?php if ($filtroTipo || $filtroCat): ?>
                <a href="<?= url('/galeria') ?>" class="btn btn-navy btn-sm">Ver Toda a Galeria</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <!-- Grelha uniforme 16:10 -->
        <div class="gallery-portfolio-grid">
            <?php foreach ($items as $item):
                $catLabel = labelCategoria($item['categoria']);
                $titulo   = $item['titulo'];
                $desc     = $item['descricao'] ?? '';
                $isVideo  = $item['tipo'] === 'video';
                $mediaSrc = url($item['url_ou_caminho']);
                $thumb    = $isVideo ? youtubeThumbnail($item['url_ou_caminho']) : null;
            ?>
            <article class="media-card <?= $isVideo ? 'is-video' : 'is-photo' ?>">
                <?php if ($isVideo): ?>
                <button type="button"
                        class="media-card-thumb"
                        onclick="abrirVideo(<?= htmlspecialchars(json_encode($mediaSrc), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($titulo), ENT_QUOTES) ?>)"
                        aria-label="Reproduzir vídeo: <?= htmlspecialchars($titulo) ?>">
                    <?php if ($thumb): ?>
                        <img src="<?= htmlspecialchars($thumb) ?>" alt="<?= htmlspecialchars($titulo) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="media-card-video-bg"></div>
                    <?php endif; ?>
                    <span class="media-card-play" aria-hidden="true">▶</span>
                    <div class="media-card-badges">
                        <span class="media-badge video">Vídeo</span>
                        <?php if (!empty($item['destaque'])): ?>
                        <span class="media-badge featured">⭐ Destaque</span>
                        <?php endif; ?>
                    </div>
                </button>
                <?php else: ?>
                <button type="button"
                        class="media-card-thumb"
                        data-lightbox-group="galeria"
                        data-src="<?= htmlspecialchars($mediaSrc) ?>"
                        data-title="<?= htmlspecialchars($titulo) ?>"
                        data-category="<?= htmlspecialchars($catLabel) ?>"
                        data-desc="<?= htmlspecialchars($desc) ?>"
                        onclick="abrirLightbox(this)"
                        aria-label="Ampliar foto: <?= htmlspecialchars($titulo) ?>">
                    <img src="<?= htmlspecialchars($mediaSrc) ?>" alt="<?= htmlspecialchars($titulo) ?>" loading="lazy">
                    <?php if (!empty($item['destaque'])): ?>
                    <div class="media-card-badges">
                        <span class="media-badge featured">⭐ Destaque</span>
                    </div>
                    <?php endif; ?>
                    <span class="media-card-zoom" aria-hidden="true">🔍 Ampliar</span>
                </button>
                <?php endif; ?>

                <div class="media-card-body">
                    <span class="media-card-cat"><?= htmlspecialchars($catLabel) ?></span>
                    <h2 class="media-card-title"><?= htmlspecialchars($titulo) ?></h2>
                    <?php if ($desc): ?>
                        <p class="media-card-desc"><?= htmlspecialchars(truncar($desc, 95)) ?></p>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- Paginação -->
        <?php if ($pag['total_paginas'] > 1): ?>
        <div class="pagination">
            <?php if ($pag['tem_anterior']): ?>
                <a href="<?= htmlspecialchars($galeriaUrl($filtroTipo, $filtroCat, $paginaActual - 1)) ?>">← Anterior</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $pag['total_paginas']; $i++): ?>
                <?php if ($i === $paginaActual): ?>
                    <span class="ativo"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($galeriaUrl($filtroTipo, $filtroCat, $i)) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($pag['tem_proximo']): ?>
                <a href="<?= htmlspecialchars($galeriaUrl($filtroTipo, $filtroCat, $paginaActual + 1)) ?>">Próximo →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
</div>

<?php include __DIR__ . '/partials/_footer.php'; ?>
