<?php
/**
 * Gera uma página de serviço a partir de um config array
 * Incluído pelas 4 páginas de serviço
 */

$pdo = getDB();
limparMidiaExemplo();

// Posts da categoria
$postsServico = $pdo->prepare("SELECT * FROM posts WHERE categoria = :cat AND publicado = 1 ORDER BY criado_em DESC LIMIT 3");
$postsServico->execute([':cat' => $servicoSlug]);
$postsServico = $postsServico->fetchAll();

// Média da categoria
$midiaServico = $pdo->prepare("SELECT * FROM midia WHERE categoria = :cat ORDER BY destaque DESC, criado_em DESC LIMIT 6");
$midiaServico->execute([':cat' => $servicoSlug]);
$midiaServico = $midiaServico->fetchAll();

$pageTitle = $servicoTitulo;
$metaDesc  = $servicoDesc;
$navSolid  = true;
?>
<?php include __DIR__ . '/../partials/_header.php'; ?>
<div style="padding-top:var(--nav-h);">

<!-- Hero do Serviço -->
<section class="page-hero" style="background:var(--navy-dark);min-height:400px;display:flex;align-items:center;">
    <div style="position:absolute;inset:0;background:<?= htmlspecialchars($servicoGradiente ?? 'linear-gradient(135deg,#0D1B35,#1B2D5B)') ?>;opacity:.6;"></div>
    <div class="container page-hero-content" style="position:relative;z-index:1;width:100%;">
        <div class="breadcrumb">
            <a href="<?= url('/') ?>">Início</a> <span>/</span>
            <a href="<?= url('/#ecossistema') ?>">Serviços</a> <span>/</span>
            <span><?= htmlspecialchars($servicoTitulo) ?></span>
        </div>
        <div style="font-size:56px;margin-bottom:16px;line-height:1;"><?= htmlspecialchars($servicoIcone) ?></div>
        <h1 style="color:#fff;font-weight:900;"><?= htmlspecialchars($servicoTitulo) ?></h1>
        <p style="color:rgba(255,255,255,.78);font-size:16px;margin-top:12px;max-width:560px;line-height:1.75;">
            <?= htmlspecialchars($servicoDesc) ?>
        </p>
        <a href="<?= url('/contacto') ?>" class="btn btn-gold" style="margin-top:28px;">Solicitar Proposta →</a>
    </div>
</section>

<!-- O que oferecemos -->
<section class="section">
    <div class="container">
        <div style="text-align:center;margin-bottom:56px;">
            <span class="section-eyebrow"><?= htmlspecialchars($servicoTitulo) ?></span>
            <h2 class="section-title">O Que Oferecemos</h2>
            <p class="section-lead" style="margin:0 auto;text-align:center;"><?= htmlspecialchars($servicoIntro) ?></p>
        </div>
        <div class="card-grid-3">
            <?php foreach ($servicoServicos as $s): ?>
            <div class="feature-card">
                <div class="feature-icon"><?= htmlspecialchars($s['icone'] ?? '📌') ?></div>
                <h3><?= htmlspecialchars($s['titulo'] ?? '') ?></h3>
                <p><?= htmlspecialchars($s['desc'] ?? '') ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Porque escolher a Atlas (Split responsivo) -->
<section class="section section-light">
    <div class="container">
        <div class="service-split-grid">
            <div>
                <span class="section-eyebrow">Vantagens</span>
                <h2 class="section-title">Porque Escolher a Atlas?</h2>
                <div style="display:flex;flex-direction:column;gap:20px;margin-top:28px;">
                    <?php foreach ($servicoVantagens as $v): ?>
                    <div style="display:flex;gap:16px;align-items:flex-start;">
                        <div style="width:44px;height:44px;background:rgba(26,42,94,.06);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;color:var(--navy);"><?= htmlspecialchars($v['icone'] ?? '✓') ?></div>
                        <div>
                            <h4 style="font-size:15px;font-weight:700;color:var(--navy);margin-bottom:4px;"><?= htmlspecialchars($v['titulo'] ?? '') ?></h4>
                            <p style="font-size:14px;color:var(--gray-500);line-height:1.6;"><?= htmlspecialchars($v['desc'] ?? '') ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div style="background:linear-gradient(135deg,var(--navy),var(--navy-mid));border-radius:var(--radius-lg);min-height:320px;height:100%;max-height:400px;display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-md);position:relative;overflow:hidden;">
                <div style="position:absolute;inset:0;opacity:.03;background-image:repeating-linear-gradient(0deg,transparent,transparent 30px,rgba(255,255,255,1) 30px,rgba(255,255,255,1) 31px),repeating-linear-gradient(90deg,transparent,transparent 30px,rgba(255,255,255,1) 30px,rgba(255,255,255,1) 31px);"></div>
                <span style="font-size:120px;opacity:.25;z-index:1;"><?= htmlspecialchars($servicoIcone) ?></span>
            </div>
        </div>
    </div>
</section>

<!-- Mídia da categoria -->
<?php if (!empty($midiaServico)): ?>
<section class="section">
    <div class="container">
        <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:32px;gap:16px;flex-wrap:wrap;">
            <div>
                <span class="section-eyebrow">Multimédia</span>
                <h2 class="section-title" style="margin-bottom:0;">Galeria — <?= htmlspecialchars($servicoTitulo) ?></h2>
            </div>
            <a href="<?= url('/galeria?cat=' . urlencode($servicoSlug)) ?>" class="btn btn-outline-navy btn-sm">Ver Mais →</a>
        </div>
        <div class="gallery-portfolio-grid">
            <?php foreach (array_slice($midiaServico, 0, 6) as $item):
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
                        <span class="media-badge video">🎥 Vídeo</span>
                    </div>
                </button>
                <?php else: ?>
                <button type="button"
                        class="media-card-thumb"
                        data-lightbox-group="servico-<?= htmlspecialchars($servicoSlug) ?>"
                        data-src="<?= htmlspecialchars($mediaSrc) ?>"
                        data-title="<?= htmlspecialchars($titulo) ?>"
                        data-category="<?= htmlspecialchars($catLabel) ?>"
                        data-desc="<?= htmlspecialchars($desc) ?>"
                        onclick="abrirLightbox(this)"
                        aria-label="Ampliar foto: <?= htmlspecialchars($titulo) ?>">
                    <img src="<?= htmlspecialchars($mediaSrc) ?>" alt="<?= htmlspecialchars($titulo) ?>" loading="lazy">
                    <div class="media-card-badges">
                        <span class="media-badge photo">📷 Foto</span>
                    </div>
                    <span class="media-card-zoom" aria-hidden="true">🔍 Ampliar</span>
                </button>
                <?php endif; ?>
                <div class="media-card-body">
                    <h3 class="media-card-title"><?= htmlspecialchars($titulo) ?></h3>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Últimas notícias da categoria -->
<?php if (!empty($postsServico)): ?>
<section class="section section-light">
    <div class="container">
        <span class="section-eyebrow">Blog</span>
        <h2 class="section-title">Últimas Notícias — <?= htmlspecialchars($servicoTitulo) ?></h2>
        <div class="news-grid" style="margin-top:32px;">
            <?php foreach ($postsServico as $post): ?>
            <article class="news-card">
                <div class="news-img-wrapper">
                    <?php if ($post['imagem_destaque']): ?>
                    <img src="<?= htmlspecialchars(url($post['imagem_destaque'])) ?>" alt="<?= htmlspecialchars($post['titulo']) ?>">
                    <?php else: ?>
                    <div class="news-img-placeholder" style="background:var(--navy);color:rgba(255,255,255,.2);font-size:48px;display:flex;align-items:center;justify-content:center;height:100%;"><?= htmlspecialchars($servicoIcone) ?></div>
                    <?php endif; ?>
                </div>
                <div class="news-body">
                    <h3 class="news-title"><?= htmlspecialchars($post['titulo']) ?></h3>
                    <p class="news-excerpt"><?= htmlspecialchars(truncar($post['resumo'] ?: strip_tags($post['corpo']), 100)) ?></p>
                    <div class="news-footer">
                        <span class="news-date"><?= formatarData($post['criado_em']) ?></span>
                        <a href="<?= url('/post?slug=' . urlencode($post['slug'])) ?>" class="news-link">Ler →</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="section section-navy" style="padding:88px 0;text-align:center;position:relative;overflow:hidden;">
    <div style="position:absolute;inset:0;opacity:.03;background-image:repeating-linear-gradient(0deg,transparent,transparent 40px,rgba(255,255,255,1) 40px,rgba(255,255,255,1) 41px),repeating-linear-gradient(90deg,transparent,transparent 40px,rgba(255,255,255,1) 40px,rgba(255,255,255,1) 41px);"></div>
    <div class="container" style="position:relative;z-index:1;">
        <span style="font-size:48px;display:block;margin-bottom:20px;line-height:1;"><?= htmlspecialchars($servicoIcone) ?></span>
        <h2 style="color:#fff;font-size:clamp(1.6rem,3vw,2.2rem);margin-bottom:16px;font-weight:900;">Pronto para avançar?</h2>
        <p style="color:rgba(255,255,255,.7);font-size:16px;max-width:480px;margin:0 auto 36px;line-height:1.7;">
            A equipa da <?= htmlspecialchars(config('site_nome', 'Atlas Centro Sul')) ?> está disponível para apresentar soluções personalizadas na área de <?= htmlspecialchars(mb_strtolower($servicoTitulo, 'UTF-8')) ?>.
        </p>
        <a href="<?= url('/contacto') ?>" class="btn btn-gold" style="font-size:14px;padding:16px 40px;">Contacte-nos Hoje →</a>
    </div>
</section>

</div>
<?php include __DIR__ . '/../partials/_footer.php'; ?>
