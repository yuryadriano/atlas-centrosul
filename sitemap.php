<?php
/**
 * Atlas Centro Sul — Gerador Dinâmico de Sitemap XML
 * Protocolo: https://www.sitemaps.org/schemas/sitemap/0.9
 */

require_once __DIR__ . '/app/db.php';

header('Content-Type: application/xml; charset=utf-8');

$dominioBase = 'https://atlascentrosul.ao';
$dataPadrao  = date('Y-m-d');

// ── 1. Rotas Públicas Estáticas / Institucionais ────────────────
$paginasEstaticas = [
    [
        'loc'        => $dominioBase . '/',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'daily',
        'priority'   => '1.0'
    ],
    [
        'loc'        => $dominioBase . '/sobre',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'monthly',
        'priority'   => '0.5'
    ],
    [
        'loc'        => $dominioBase . '/blog',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'daily',
        'priority'   => '0.8'
    ],
    [
        'loc'        => $dominioBase . '/galeria',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'weekly',
        'priority'   => '0.6'
    ],
    [
        'loc'        => $dominioBase . '/contacto',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'monthly',
        'priority'   => '0.5'
    ],
    [
        'loc'        => $dominioBase . '/servicos/energia-industria',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'monthly',
        'priority'   => '0.5'
    ],
    [
        'loc'        => $dominioBase . '/servicos/saude-bem-estar',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'monthly',
        'priority'   => '0.5'
    ],
    [
        'loc'        => $dominioBase . '/servicos/agronegocio',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'monthly',
        'priority'   => '0.5'
    ],
    [
        'loc'        => $dominioBase . '/servicos/comercio-investimentos',
        'lastmod'    => $dataPadrao,
        'changefreq' => 'monthly',
        'priority'   => '0.5'
    ],
];

// ── 2. Rotas Dinâmicas de Posts Publicados ──────────────────────
$postsDinamicos = [];
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT slug, atualizado_em, criado_em FROM posts WHERE publicado = 1 ORDER BY atualizado_em DESC");
    $posts = $stmt->fetchAll();

    foreach ($posts as $post) {
        $timestamp = !empty($post['atualizado_em']) ? strtotime($post['atualizado_em']) : strtotime($post['criado_em']);
        $lastmod = $timestamp ? date('Y-m-d', $timestamp) : $dataPadrao;

        $postsDinamicos[] = [
            'loc'        => $dominioBase . '/post?slug=' . urlencode($post['slug']),
            'lastmod'    => $lastmod,
            'changefreq' => 'weekly',
            'priority'   => '0.7'
        ];
    }
} catch (Exception $e) {
    // Caso ocorra erro na base de dados, mantém apenas as páginas estáticas
}

// ── 3. Montagem do XML ──────────────────────────────────────────
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach (array_merge($paginasEstaticas, $postsDinamicos) as $url): ?>
    <url>
        <loc><?= htmlspecialchars($url['loc'], ENT_XML1, 'UTF-8') ?></loc>
        <lastmod><?= htmlspecialchars($url['lastmod'], ENT_XML1, 'UTF-8') ?></lastmod>
        <changefreq><?= htmlspecialchars($url['changefreq'], ENT_XML1, 'UTF-8') ?></changefreq>
        <priority><?= htmlspecialchars($url['priority'], ENT_XML1, 'UTF-8') ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
