<?php
/**
 * Atlas Centro Sul — Home Page
 * Inspirado em: omatapalo.com
 */
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/auth.php';
iniciarSessao();

$pdo = getDB();
limparMidiaExemplo();
$posts = $pdo->query("SELECT * FROM posts WHERE publicado = 1 ORDER BY criado_em DESC LIMIT 3")->fetchAll();
$midiaDestaque = $pdo->query("SELECT * FROM midia WHERE destaque = 1 ORDER BY criado_em DESC LIMIT 6")->fetchAll();

$pageTitle = null;
$metaDesc  = config('sobre_resumo', 'Atlas Centro Sul — Uma Marca, Múltiplas Soluções. Energia, Saúde, Agronegócio e Comércio em Angola.');
$videoYoutubeRaw = trim(config('video_homepage'));
$videoYoutube    = $videoYoutubeRaw !== '' ? normalizarVideoEmbed($videoYoutubeRaw) : '';

$provinciaLbl   = trim(config('provincia', 'Huambo'));
$provinciaCurta = preg_replace('/^Prov[ií]ncia\s+d[eao]\s+/iu', '', $provinciaLbl) ?: 'Huambo';
$paisLbl        = trim(config('pais', 'Angola')) ?: 'Angola';
$localBadge     = $provinciaCurta . ' · ' . $paisLbl;
$mapaQuery      = urlencode(trim(config('morada', '') . ' ' . $provinciaCurta . ' ' . $paisLbl));

$flash = obterFlash();
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['formulario_contacto'])) {
    // Honeypot anti-spam
    if (!empty($_POST['website'])) {
        flashMensagem('success', '✅ Mensagem enviada! Responderemos o mais brevemente possível.');
        header('Location: ' . url('/#contacto'));
        exit;
    }

    if (!verificarCSRFPost()) {
        $erros[] = 'Sessão expirada. Por favor, recarregue a página e tente novamente.';
    } else {
        $nome     = sanitizar($_POST['nome'] ?? '');
        $email    = sanitizar($_POST['email'] ?? '');
        $telefone = sanitizar($_POST['telefone'] ?? '');
        $assunto  = sanitizar($_POST['assunto'] ?? '');
        $mensagem = sanitizar($_POST['mensagem'] ?? '');

        if (empty($nome))     $erros[] = 'O seu nome é obrigatório.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
        if (empty($mensagem)) $erros[] = 'A mensagem não pode estar em branco.';

        if (empty($erros)) {
            $stmt = $pdo->prepare("INSERT INTO mensagens (nome,email,telefone,assunto,mensagem) VALUES (:nome,:email,:tel,:assunto,:msg)");
            $stmt->execute([':nome'=>$nome,':email'=>$email,':tel'=>$telefone,':assunto'=>$assunto,':msg'=>$mensagem]);
            flashMensagem('success', '✅ Mensagem enviada! Responderemos o mais brevemente possível.');
            header('Location: ' . url('/#contacto'));
            exit;
        }
    }
}
?>
<?php include __DIR__ . '/partials/_header.php'; ?>

<main>

<!-- ══════════════════════════════════════════════
     HERO — Vídeo/Fundo fullscreen
     ══════════════════════════════════════════════ -->
<?php
$slogan1 = config('site_slogan_1');
$slogan2 = config('site_slogan_2');
if (empty($slogan1) && empty($slogan2)) {
    $slogan = config('site_slogan', 'Uma Marca, Múltiplas Soluções.');
    $partes = explode(',', $slogan, 2);
    $slogan1 = trim($partes[0] ?? 'Uma Marca');
    $slogan2 = trim($partes[1] ?? 'Múltiplas Soluções.');
}
?>
<?php if ($videoYoutube):
    $sep = str_contains($videoYoutube, '?') ? '&' : '?';
    $videoHeroSrc = $videoYoutube . $sep . 'autoplay=1&mute=1&loop=1&controls=0&disablekb=1&playsinline=1&rel=0&modestbranding=1';
    $ytId = youtubeThumbnail($videoYoutube);
    if (preg_match('#embed/([a-zA-Z0-9_-]{11})#', $videoYoutube, $mId) && !str_contains($videoHeroSrc, 'playlist=')) {
        $videoHeroSrc .= '&playlist=' . $mId[1];
    }
?>
<section class="hero-video" id="hero">
    <div class="hero-video-bg">
        <iframe
            src="<?= htmlspecialchars($videoHeroSrc) ?>"
            allow="autoplay; encrypted-media"
            allowfullscreen
            frameborder="0">
        </iframe>
    </div>
    <div class="hero-video-overlay"></div>
    <div class="hero-video-content fade-up">
        <div class="hero-eyebrow">
            <?= htmlspecialchars($localBadge) ?>
        </div>
        <h1>
            <?= htmlspecialchars($slogan1) ?><?php if ($slogan2): ?>,<br><span><?= htmlspecialchars($slogan2) ?></span><?php endif; ?>
        </h1>
        <p><?= htmlspecialchars(config('hero_subtitulo', 'A Atlas Centro Sul atua nos setores de energia, saúde, agronegócio e comércio — criando valor sustentável para Angola.')) ?></p>
        <div style="display:flex;gap:16px;flex-wrap:wrap;">
            <a href="<?= url('/sobre') ?>" class="btn btn-white">Conhecer a Atlas</a>
            <a href="<?= url('/contacto') ?>" class="btn btn-outline-white">Contacto</a>
        </div>
    </div>
    <div class="hero-scroll-hint">Scroll</div>
</section>
<?php else: ?>
<section class="hero-static" id="hero">
    <div class="hero-video-overlay"></div>
    <div class="hero-video-content fade-up" style="position:relative;z-index:2;">
        <div class="hero-eyebrow">
            <?= htmlspecialchars($localBadge) ?>
        </div>
        <h1>
            <?= htmlspecialchars($slogan1) ?><?php if ($slogan2): ?>,<br><span><?= htmlspecialchars($slogan2) ?></span><?php endif; ?>
        </h1>
        <p><?= htmlspecialchars(config('hero_subtitulo', 'A Atlas Centro Sul atua nos setores de energia & indústria, saúde & bem-estar, agronegócio e comércio — criando valor sustentável para Angola.')) ?></p>
        <div style="display:flex;gap:16px;flex-wrap:wrap;">
            <a href="<?= url('/sobre') ?>" class="btn btn-white">Conhecer a Atlas</a>
            <a href="<?= url('/contacto') ?>" class="btn btn-outline-white">Contacto</a>
        </div>
    </div>
    <div class="hero-scroll-hint">Scroll</div>
</section>
<?php endif; ?>


<!-- ══════════════════════════════════════════════
     MARQUEE — ticker de setores
     ══════════════════════════════════════════════ -->
<div class="marquee-bar" aria-hidden="true">
    <div class="marquee-track">
        <?php
        $items = [
            [labelCategoria('energia-industria'),      iconeCategoria('energia-industria')],
            [labelCategoria('saude-bem-estar'),        iconeCategoria('saude-bem-estar')],
            [labelCategoria('agronegocio'),            iconeCategoria('agronegocio')],
            [labelCategoria('comercio-investimentos'), iconeCategoria('comercio-investimentos')],
            [$localBadge,                              '🌍'],
            ['Fazemos Acontecer',                      '•'],
        ];
        for ($rep = 0; $rep < 4; $rep++):
            foreach ($items as $it): ?>
        <span class="marquee-item">
            <span><?= htmlspecialchars($it[0]) ?></span>
            <span class="marquee-sep"><?= htmlspecialchars($it[1]) ?></span>
        </span>
        <?php endforeach;
        endfor; ?>
    </div>
</div>


<!-- ══════════════════════════════════════════════
     SOBRE — Split Fotográfico
     ══════════════════════════════════════════════ -->
<div class="split-section" id="sobre">
    <div class="split-visual">
        <img src="<?= htmlspecialchars(imagemSite('img_sobre', '/assets/img/sobre-institucional.jpg')) ?>" alt="Operações e Infraestrutura <?= htmlspecialchars(config('site_nome', 'Atlas Centro Sul')) ?>" class="split-visual-img" loading="lazy">
        <div class="split-visual-overlay"></div>
        <div class="split-badge">
            <svg class="split-badge-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            <div>
                <div class="split-badge-num"><?= htmlspecialchars($localBadge) ?></div>
                <div class="split-badge-lbl">Operações & Gestão Multissectorial</div>
            </div>
        </div>
    </div>
    <div class="split-content">
        <span class="section-eyebrow"><?= htmlspecialchars(config('home_sobre_subtitulo', 'Quem Somos')) ?></span>
        <h2 class="section-title" style="margin-bottom:20px;">
            <?= nl2br(htmlspecialchars(config('home_sobre_titulo', "A Atlas\nCentro Sul"))) ?>
        </h2>
        <p style="font-size:15px;line-height:1.75;margin-bottom:16px;white-space:pre-line;"><?= htmlspecialchars(config('home_sobre_texto_1', 'Fundada em 2025 em Huambo, a Atlas Centro Sul — Comércio e Serviços, Lda nasceu da visão de empreendedores angolanos determinados a criar uma empresa de referência no centro-sul de Angola.')) ?></p>
        <p style="font-size:14px;color:var(--gray-500);line-height:1.7;margin-bottom:28px;white-space:pre-line;"><?= htmlspecialchars(config('home_sobre_texto_2', 'Duas palavras dão vida à nossa cultura: Fazemos Acontecer! Assumimos um papel activo na construção de uma Angola mais sustentável e com mais serviços.')) ?></p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="<?= url('/sobre') ?>" class="btn btn-navy">A Nossa História</a>
            <a href="<?= url('/contacto') ?>" class="btn btn-outline-navy">Contacto</a>
        </div>
    </div>
</div>


<!-- ══════════════════════════════════════════════
     STATS BAR — Números impactantes
     ══════════════════════════════════════════════ -->
<div class="stats-bar">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-num counter" data-target="4">4</span>
                <span class="stat-label">Pilares Estratégicos</span>
            </div>
            <div class="stat-item">
                <span class="stat-num"><?= htmlspecialchars($provinciaCurta) ?></span>
                <span class="stat-label">Centro-Sul de <?= htmlspecialchars($paisLbl) ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-num counter" data-target="2">2</span>
                <span class="stat-label">Gerentes Fundadores</span>
            </div>
            <div class="stat-item">
                <span class="stat-num"><?= htmlspecialchars(config('ano_fundacao', '2025')) ?></span>
                <span class="stat-label">Ano de Fundação</span>
            </div>
        </div>
    </div>
</div>


<!-- ══════════════════════════════════════════════
     OS 4 PILARES — Grid com Fotografia e Config Dinâmica
     ══════════════════════════════════════════════ -->
<?php
$pilaresHome = [
    [
        'href'     => url('/servicos/energia-industria'),
        'img'      => imagemSite('img_pilar_energia', '/assets/img/setor-energia.jpg'),
        'icone'    => config('home_pilar1_icone', '⚙️'),
        'titulo'   => config('home_pilar1_titulo', 'Energia & Indústria'),
        'desc'     => config('home_pilar1_desc', 'Manutenção eletromecânica, soldadura, pintura industrial e apoio técnico especializado ao sector petrolífero onshore e offshore.'),
        'cta'      => 'Conhecer soluções industriais →',
    ],
    [
        'href'     => url('/servicos/saude-bem-estar'),
        'img'      => imagemSite('img_pilar_saude', '/assets/img/setor-saude.jpg'),
        'icone'    => config('home_pilar2_icone', '🏥'),
        'titulo'   => config('home_pilar2_titulo', 'Saúde & Bem-Estar'),
        'desc'     => config('home_pilar2_desc', 'Clínicas, fisioterapia, laboratórios clínicos e fornecimento de equipamentos médicos e hospitalares de alta qualidade.'),
        'cta'      => 'Ver serviços de saúde →',
    ],
    [
        'href'     => url('/servicos/agronegocio'),
        'img'      => imagemSite('img_pilar_agro', '/assets/img/setor-agro.jpg'),
        'icone'    => config('home_pilar3_icone', '🌾'),
        'titulo'   => config('home_pilar3_titulo', 'Agronegócio'),
        'desc'     => config('home_pilar3_desc', 'Produção, transformação e comercialização de produtos agrícolas — do campo ao mercado, impulsionando a segurança alimentar.'),
        'cta'      => 'Explorar agronegócio →',
    ],
    [
        'href'     => url('/servicos/comercio-investimentos'),
        'img'      => imagemSite('img_pilar_comercio', '/assets/img/setor-comercio.jpg'),
        'icone'    => config('home_pilar4_icone', '🏢'),
        'titulo'   => config('home_pilar4_titulo', 'Comércio & Investimentos'),
        'desc'     => config('home_pilar4_desc', 'Comércio geral de bens e serviços e gestão estratégica de participações sociais em empresas parceiras no ecossistema Atlas.'),
        'cta'      => 'Consultar investimentos →',
    ],
];
?>
<section class="section section-white" id="ecossistema">
    <div class="container">
        <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:44px;gap:24px;flex-wrap:wrap;">
            <div>
                <span class="section-eyebrow"><?= htmlspecialchars(config('home_pilares_subtitulo', 'Ecossistema Atlas')) ?></span>
                <h2 class="section-title"><?= nl2br(htmlspecialchars(config('home_pilares_titulo', "Os 4 Pilares\nEstratégicos"))) ?></h2>
            </div>
            <p class="section-lead" style="max-width:440px;white-space:pre-line;"><?= htmlspecialchars(config('home_pilares_lead', 'Atuamos em setores complementares que se fortalecem mutuamente — da energia ao campo, da saúde ao comércio.')) ?></p>
        </div>
        <div class="pilares-grid">
            <?php foreach ($pilaresHome as $pilar):
                $tituloInline = trim(preg_replace('/\s+/', ' ', $pilar['titulo']));
            ?>
            <a href="<?= $pilar['href'] ?>" class="pilar-card">
                <div class="pilar-card-thumb">
                    <img src="<?= htmlspecialchars($pilar['img']) ?>" alt="<?= htmlspecialchars($tituloInline) ?>" loading="lazy">
                    <span class="pilar-thumb-badge"><?= htmlspecialchars($pilar['icone'] . ' ' . $tituloInline) ?></span>
                </div>
                <div class="pilar-card-body">
                    <h3 class="pilar-title"><?= htmlspecialchars($tituloInline) ?></h3>
                    <p class="pilar-desc"><?= htmlspecialchars($pilar['desc']) ?></p>
                    <span class="pilar-arrow"><?= htmlspecialchars($pilar['cta']) ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- ══════════════════════════════════════════════
     FRASE MANIFESTO COM FUNDO INDUSTRIAL
     ══════════════════════════════════════════════ -->
<section class="manifesto-section">
    <div class="manifesto-bg"></div>
    <div class="manifesto-overlay"></div>
    <div class="container manifesto-content">
        <p class="manifesto-eyebrow">
            <?= htmlspecialchars(config('manifesto_subtitulo', 'A Nossa Cultura')) ?>
        </p>
        <h2 class="manifesto-title">
            <?= nl2br(htmlspecialchars(config('manifesto_titulo', "Fazemos\nAcontecer!"))) ?>
        </h2>
        <p class="manifesto-text">
            <?= htmlspecialchars(config('manifesto_texto', 'Assumimos um papel activo na construção de uma Angola mais sustentável, mais próxima e com mais serviços.')) ?>
        </p>
    </div>
</section>


<!-- ══════════════════════════════════════════════
     GALERIA DE DESTAQUES (cartões uniformes 16:10)
     ══════════════════════════════════════════════ -->
<?php if (!empty($midiaDestaque)): ?>
<section class="section section-light" id="galeria">
    <div class="container">
        <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:32px;gap:24px;flex-wrap:wrap;">
            <div>
                <span class="section-eyebrow">Multimédia</span>
                <h2 class="section-title" style="margin-bottom:0;">Galeria de Projetos</h2>
            </div>
            <a href="<?= url('/galeria') ?>" class="btn btn-navy btn-sm">Ver Galeria Completa →</a>
        </div>
        <div class="gallery-portfolio-grid">
            <?php foreach (array_slice($midiaDestaque, 0, 6) as $item):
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
                        data-lightbox-group="home"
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
                    <span class="media-card-cat"><?= htmlspecialchars($catLabel) ?></span>
                    <h3 class="media-card-title"><?= htmlspecialchars($titulo) ?></h3>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ══════════════════════════════════════════════
     BLOG / NOTÍCIAS
     ══════════════════════════════════════════════ -->
<?php if (!empty($posts)): ?>
<section class="section" id="noticias">
    <div class="container">
        <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:48px;gap:24px;flex-wrap:wrap;">
            <div>
                <span class="section-eyebrow">Blog & Notícias</span>
                <h2 class="section-title" style="margin-bottom:0;">Últimas<br>Novidades</h2>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <button class="carousel-nav-btn" onclick="slideNews('prev')" aria-label="Anterior">←</button>
                <button class="carousel-nav-btn" onclick="slideNews('next')" aria-label="Seguinte">→</button>
                <a href="<?= url('/blog') ?>" class="btn btn-outline-navy btn-sm" style="margin-left:8px;">Ver Todos</a>
            </div>
        </div>
        <div class="news-carousel-wrapper">
            <div class="news-carousel" id="newsCarousel">
                <?php foreach ($posts as $post): ?>
                <article class="news-card">
                    <div class="news-img-wrapper">
                        <?php if ($post['imagem_destaque']): ?>
                        <img src="<?= htmlspecialchars(url($post['imagem_destaque'])) ?>" alt="<?= htmlspecialchars($post['titulo']) ?>">
                        <?php else: ?>
                        <div class="news-img-placeholder" style="background:var(--navy);color:rgba(255,255,255,.2);font-size:56px;display:flex;align-items:center;justify-content:center;height:100%;">
                            <?= htmlspecialchars(iconeCategoria($post['categoria'])) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="news-body">
                        <span class="news-category"><?= htmlspecialchars(labelCategoria($post['categoria'])) ?></span>
                        <h3 class="news-title"><?= htmlspecialchars($post['titulo']) ?></h3>
                        <p class="news-excerpt"><?= htmlspecialchars(truncar($post['resumo'] ?: strip_tags($post['corpo']), 120)) ?></p>
                        <div class="news-footer">
                            <span class="news-date"><?= formatarData($post['criado_em']) ?></span>
                            <a href="<?= url('/post?slug=' . urlencode($post['slug'])) ?>" class="news-link">Ler mais →</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<script>
function slideNews(direction) {
    const carousel = document.getElementById('newsCarousel');
    if (!carousel) return;
    const card = carousel.querySelector('.news-card');
    const scrollAmount = (card ? card.offsetWidth : 360) + 24;
    carousel.scrollLeft += direction === 'prev' ? -scrollAmount : scrollAmount;
}
</script>
<?php endif; ?>

</main>

<!-- ══════════════════════════════════════════════
     ÁREA DE CONTACTO COMPLETA NA HOME PAGE
     ══════════════════════════════════════════════ -->
<section class="section section-light" id="contacto" style="border-top:1px solid var(--gray-200);">
    <div class="container">
        <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['tipo']) ?>"><?= htmlspecialchars($flash['mensagem']) ?></div>
        <?php endif; ?>

        <div class="contact-grid">
            <!-- Formulário -->
            <div>
                <span class="section-eyebrow">Envie uma Mensagem</span>
                <h2 class="section-title" style="margin-bottom:32px;">Estamos aqui para si</h2>

                <?php if (!empty($erros)): ?>
                <div class="alert alert-danger">
                    <ul style="padding-left:16px;margin:0;list-style:square;">
                        <?php foreach ($erros as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="POST" action="#contacto" class="contact-form" id="contactoForm">
                    <input type="hidden" name="formulario_contacto" value="1">
                    <?= campoCSRF() ?>
                    <!-- Honeypot invisível anti-bot -->
                    <div style="position:absolute;left:-9999px;" aria-hidden="true">
                        <label for="website">Website</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome">Nome Completo *</label>
                            <input type="text" id="nome" name="nome" class="form-control"
                                   placeholder="O seu nome" value="<?= htmlspecialchars(!empty($erros) ? ($_POST['nome'] ?? '') : '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" class="form-control"
                                   placeholder="email@exemplo.com" value="<?= htmlspecialchars(!empty($erros) ? ($_POST['email'] ?? '') : '') ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="telefone">Telefone / WhatsApp</label>
                            <input type="tel" id="telefone" name="telefone" class="form-control"
                                   placeholder="+244 9XX XXX XXX" value="<?= htmlspecialchars(!empty($erros) ? ($_POST['telefone'] ?? '') : '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="assunto">Assunto</label>
                            <input type="text" id="assunto" name="assunto" class="form-control"
                                   placeholder="Motivo do contacto" value="<?= htmlspecialchars(!empty($erros) ? ($_POST['assunto'] ?? '') : '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="mensagem">Mensagem *</label>
                        <textarea id="mensagem" name="mensagem" class="form-control" rows="6"
                                  placeholder="Descreva como podemos ajudá-lo..." required><?= htmlspecialchars(!empty($erros) ? ($_POST['mensagem'] ?? '') : '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-navy" style="width:100%;justify-content:center;padding:16px 20px;font-size:15px;">
                        📨 Enviar Mensagem
                    </button>
                </form>
            </div>

            <!-- Informações de contacto -->
            <div>
                <span class="section-eyebrow">Informações</span>
                <h2 class="section-title" style="margin-bottom:24px;">Onde nos encontrar</h2>

                <div class="contact-info-card">
                    <h3>📍 Sede</h3>
                    <p style="font-size:14px;line-height:1.7;">
                        <?= htmlspecialchars(config('morada')) ?><br>
                        <?= htmlspecialchars(config('municipio')) ?>, <?= htmlspecialchars($provinciaLbl) ?><br>
                        <?= htmlspecialchars($paisLbl) ?>
                    </p>
                </div>

                <?php if (config('telefone_1') || config('telefone_2') || config('whatsapp')): ?>
                <div class="contact-info-card">
                    <h3>📞 Telefone</h3>
                    <?php if (config('telefone_1')): ?>
                    <p style="font-size:14px;"><a href="tel:<?= preg_replace('/\s+/', '', config('telefone_1')) ?>"><?= htmlspecialchars(config('telefone_1')) ?></a></p>
                    <?php endif; ?>
                    <?php if (config('telefone_2')): ?>
                    <p style="font-size:14px;"><a href="tel:<?= preg_replace('/\s+/', '', config('telefone_2')) ?>"><?= htmlspecialchars(config('telefone_2')) ?></a></p>
                    <?php endif; ?>
                    <?php if (config('whatsapp')): ?>
                    <p style="margin-top:8px;font-size:14px;"><a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', config('whatsapp')) ?>" target="_blank" rel="noopener" style="color:var(--navy);font-weight:700;">💬 WhatsApp disponível</a></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="contact-info-card">
                    <h3>✉️ Email</h3>
                    <?php foreach (['email_geral'=>'Geral','email_comercial'=>'Comercial','email_tecnico'=>'Técnico'] as $key => $label): ?>
                    <?php if (config($key)): ?>
                    <p style="margin-bottom:8px;font-size:14px;line-height:1.6;">
                        <strong style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--gray-500);"><?= $label ?>:</strong><br>
                        <a href="mailto:<?= htmlspecialchars(config($key)) ?>"><?= htmlspecialchars(config($key)) ?></a>
                    </p>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Redes Sociais -->
                <?php if (config('facebook') || config('instagram') || config('linkedin') || config('youtube')): ?>
                <div style="margin-top:24px;">
                    <p style="font-size:12px;font-weight:700;color:var(--navy);margin-bottom:12px;text-transform:uppercase;letter-spacing:1.5px;">Redes Sociais</p>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <?php if (config('facebook')): ?>
                        <a href="<?= htmlspecialchars(config('facebook')) ?>" target="_blank" rel="noopener" class="btn btn-outline-navy btn-sm" style="background:var(--white);">Facebook</a>
                        <?php endif; ?>
                        <?php if (config('instagram')): ?>
                        <a href="<?= htmlspecialchars(config('instagram')) ?>" target="_blank" rel="noopener" class="btn btn-outline-navy btn-sm" style="background:var(--white);">Instagram</a>
                        <?php endif; ?>
                        <?php if (config('linkedin')): ?>
                        <a href="<?= htmlspecialchars(config('linkedin')) ?>" target="_blank" rel="noopener" class="btn btn-outline-navy btn-sm" style="background:var(--white);">LinkedIn</a>
                        <?php endif; ?>
                        <?php if (config('youtube')): ?>
                        <a href="<?= htmlspecialchars(config('youtube')) ?>" target="_blank" rel="noopener" class="btn btn-outline-navy btn-sm" style="background:var(--white);">YouTube</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mapa -->
        <?php $mapsEmbed = config('maps_embed'); ?>
        <?php if ($mapsEmbed): ?>
        <div style="margin-top:60px;border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-md);">
            <iframe src="<?= htmlspecialchars($mapsEmbed) ?>" width="100%" height="380" style="border:none;display:block;" allowfullscreen loading="lazy"></iframe>
        </div>
        <?php else: ?>
        <div style="margin-top:60px;min-height:220px;padding:32px;background:var(--gray-100);border-radius:var(--radius-lg);display:flex;align-items:center;justify-content:center;flex-direction:column;gap:12px;color:var(--gray-500);border:1px solid var(--gray-200);text-align:center;">
            <span style="font-size:36px;">🗺️</span>
            <p style="font-size:14px;font-weight:600;"><?= htmlspecialchars(config('morada', $localBadge)) ?> — <a href="https://maps.google.com/?q=<?= $mapaQuery ?>" target="_blank" rel="noopener" style="color:var(--navy);font-weight:700;">Ver no Google Maps →</a></p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/partials/_footer.php'; ?>
