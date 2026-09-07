<?php
/**
 * Atlas Centro Sul — Header / Navegação Global
 */
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';
$paginaActual = $_SERVER['REQUEST_URI'] ?? '/';
function navAtivo(string $caminho): string {
    global $paginaActual;
    $uriPath = parse_url($paginaActual ?? '/', PHP_URL_PATH) ?? '/';
    $cleanPath = preg_replace('#^/atlas#', '', $uriPath);
    $cleanPath = preg_replace('#\.php$#', '', $cleanPath);
    $cleanPath = rtrim($cleanPath, '/');

    if ($cleanPath === '' || $cleanPath === '/index') {
        return ($caminho === 'index' || $caminho === '') ? 'ativo' : '';
    }
    return (strpos($cleanPath, '/' . trim($caminho, '/')) !== false) ? 'ativo' : '';
}

$s1 = config('site_slogan_1');
$s2 = config('site_slogan_2');
if (!empty($s1) || !empty($s2)) {
    $sloganGlobal = $s1 . ($s2 ? ', ' . $s2 : '');
} else {
    $sloganGlobal = config('site_slogan', 'Uma Marca, Múltiplas Soluções.');
}

// ── SEO & Canonical URLs ─────────────────────────────────────
$dominioBase = 'https://atlascentrosul.ao';
if (!isset($canonicalUrl)) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    $cleanPath = preg_replace('#^/atlas#', '', $uriPath);
    $cleanPath = preg_replace('#\.php$#', '', $cleanPath);
    $cleanPath = rtrim($cleanPath, '/');

    if ($cleanPath === '' || $cleanPath === '/index') {
        $canonicalUrl = $dominioBase . '/';
    } elseif ($cleanPath === '/post' && !empty($_GET['slug'])) {
        $canonicalUrl = $dominioBase . '/post?slug=' . urlencode(sanitizar($_GET['slug']));
    } else {
        $canonicalUrl = $dominioBase . $cleanPath;
    }
}

// ── Open Graph Image ─────────────────────────────────────────
$fallbackOgImage = $dominioBase . '/assets/img/logo.png';
$ogImageFinal = $fallbackOgImage;

if (!empty($ogImage)) {
    if (str_starts_with($ogImage, 'http://') || str_starts_with($ogImage, 'https://')) {
        $ogImageFinal = $ogImage;
    } else {
        $imgClean = preg_replace('#^/atlas#', '', $ogImage);
        $ogImageFinal = $dominioBase . '/' . ltrim($imgClean, '/');
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($metaDesc ?? $sloganGlobal . ' — ' . config('empresa_nome')) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle ?? config('site_nome', 'Atlas Centro Sul')) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDesc ?? config('sobre_resumo', '')) ?>">
    <meta property="og:type" content="<?= htmlspecialchars($ogType ?? 'website') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($ogImageFinal) ?>">
    <title><?= htmlspecialchars(($pageTitle ?? '') ? $pageTitle . ' — ' . config('site_nome', 'Atlas Centro Sul') : config('site_nome', 'Atlas Centro Sul') . ' — ' . $sloganGlobal) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>?v=<?= time() ?>">
    <?= $extraHead ?? '' ?>
</head>
<body>

<nav class="navbar <?= $navSolid ?? false ? 'solid' : '' ?>" id="navbar">
    <div class="nav-inner">
        <!-- Logo -->
        <a href="<?= url('/') ?>" class="nav-logo">
            <img src="<?= url('/assets/img/logo.png') ?>" alt="Atlas Centro Sul">
            <div class="nav-logo-text">
                <strong>Atlas Centro Sul</strong>
                <span>Comércio & Serviços</span>
            </div>
        </a>

        <!-- Links -->
        <ul class="nav-links" id="navLinks">
            <li><a href="<?= url('/') ?>" class="<?= navAtivo('index') ?>">Início</a></li>
            <li><a href="<?= url('/sobre') ?>" class="<?= navAtivo('sobre') ?>">Sobre Nós</a></li>
            <li class="nav-dropdown">
                <a href="#" class="<?= navAtivo('servicos') ?>">Serviços ▾</a>
                <div class="dropdown-menu">
                    <a href="<?= url('/servicos/energia-industria') ?>">⚙️ Energia & Indústria</a>
                    <a href="<?= url('/servicos/saude-bem-estar') ?>">🏥 Saúde & Bem-Estar</a>
                    <a href="<?= url('/servicos/agronegocio') ?>">🌾 Agronegócio</a>
                    <a href="<?= url('/servicos/comercio-investimentos') ?>">🏢 Comércio & Investimentos</a>
                </div>
            </li>
            <li><a href="<?= url('/blog') ?>" class="<?= navAtivo('blog') ?>">Blog</a></li>
            <li><a href="<?= url('/galeria') ?>" class="<?= navAtivo('galeria') ?>">Galeria</a></li>
            <li><a href="<?= url('/contacto') ?>" class="nav-cta <?= navAtivo('contacto') ?>">Contacto</a></li>
        </ul>

        <!-- Toggle mobile -->
        <button class="nav-toggle" id="navToggle" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>
