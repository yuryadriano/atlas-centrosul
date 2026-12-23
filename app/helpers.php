<?php
/**
 * Atlas Centro Sul — Funções Utilitárias
 */

require_once __DIR__ . '/db.php';

// ── Configuração de Erros em Produção ────────────────────────
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = in_array($host, ['localhost', '127.0.0.1', '[::1]']) || (strpos($host, '192.168.') === 0) || (strpos($host, '10.') === 0);
if (!$isLocal || APP_ENV === 'production' || getenv('APP_ENV') === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// ── Texto ────────────────────────────────────────────────────

function criarSlug(string $texto): string {
    $texto = mb_strtolower($texto, 'UTF-8');
    $mapa  = ['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','õ'=>'o','ô'=>'o','ú'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n'];
    $texto = strtr($texto, $mapa);
    $texto = preg_replace('/[^a-z0-9\s-]/', '', $texto);
    $texto = preg_replace('/[\s-]+/', '-', $texto);
    return trim($texto, '-');
}

function gerarSlugUnico(PDO $pdo, string $titulo, ?int $excluirId = null): string {
    $base = criarSlug($titulo);
    if ($base === '') {
        $base = 'artigo';
    }
    $slug = $base;
    $counter = 1;
    while (true) {
        if ($excluirId !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE slug = :slug AND id != :id");
            $stmt->execute([':slug' => $slug, ':id' => $excluirId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE slug = :slug");
            $stmt->execute([':slug' => $slug]);
        }
        if ((int)$stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $counter++;
    }
}

function sanitizar(string $str): string {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

function truncar(string $texto, int $limite = 150): string {
    $texto = strip_tags($texto);
    if (mb_strlen($texto, 'UTF-8') <= $limite) return $texto;
    return mb_substr($texto, 0, $limite, 'UTF-8') . '…';
}

function inicialNome(string $nome): string {
    $limpo = trim($nome);
    if ($limpo === '') return 'A';
    return mb_strtoupper(mb_substr($limpo, 0, 1, 'UTF-8'), 'UTF-8');
}

// ── Data ─────────────────────────────────────────────────────

function formatarData(string $data, bool $comDiaSemana = false): string {
    $meses = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho',
              'Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
    $dias  = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
    $ts = strtotime($data);
    if (!$ts) return $data;
    $formatado = date('d', $ts) . ' de ' . $meses[(int)date('n', $ts) - 1] . ' de ' . date('Y', $ts);
    if ($comDiaSemana) {
        $formatado = $dias[(int)date('w', $ts)] . ', ' . $formatado;
    }
    return $formatado;
}

// ── Categorias ───────────────────────────────────────────────

function labelCategoria(string $slug): string {
    $mapaConfig = [
        'energia-industria'      => ['servico_energia_industria_titulo',      'Energia & Indústria'],
        'saude-bem-estar'        => ['servico_saude_bem_estar_titulo',        'Saúde & Bem-Estar'],
        'agronegocio'            => ['servico_agronegocio_titulo',            'Agronegócio'],
        'comercio-investimentos' => ['servico_comercio_investimentos_titulo', 'Comércio & Investimentos'],
    ];
    if (isset($mapaConfig[$slug])) {
        [$chave, $padrao] = $mapaConfig[$slug];
        $val = trim(config($chave, $padrao));
        return $val !== '' ? $val : $padrao;
    }
    if ($slug === 'geral') return 'Geral';
    return ucfirst($slug);
}

function iconeCategoria(string $slug): string {
    $mapaConfig = [
        'energia-industria'      => ['servico_energia_industria_icone',      '⚙️'],
        'saude-bem-estar'        => ['servico_saude_bem_estar_icone',        '🏥'],
        'agronegocio'            => ['servico_agronegocio_icone',            '🌾'],
        'comercio-investimentos' => ['servico_comercio_investimentos_icone', '🏢'],
    ];
    if (isset($mapaConfig[$slug])) {
        [$chave, $padrao] = $mapaConfig[$slug];
        $val = trim(config($chave, $padrao));
        return $val !== '' ? $val : $padrao;
    }
    return '📌';
}

// ── Configurações do Site (cache em 1 query) ─────────────────

function config(string $chave, string $padrao = '', bool $refresh = false): string {
    static $cache = null;
    if ($refresh || $cache === null) {
        $cache = [];
        try {
            $pdo  = getDB();
            $stmt = $pdo->query("SELECT chave, valor FROM configuracoes");
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['chave']] = $row['valor'];
            }
        } catch (Exception $e) {
            $cache = [];
        }
    }
    if (array_key_exists($chave, $cache)) {
        return (string)$cache[$chave];
    }
    return $padrao;
}

function configRefresh(): void {
    config('', '', true);
}

function contarMensagensNaoLidas(): int {
    static $count = null;
    if ($count === null) {
        try {
            $count = (int)getDB()->query("SELECT COUNT(*) FROM mensagens WHERE lida = 0")->fetchColumn();
        } catch (Exception $e) {
            $count = 0;
        }
    }
    return $count;
}

/**
 * Remove automaticamente o vídeo de exemplo (dQw4w9WgXcQ) uma única vez da base de dados.
 */
function limparMidiaExemplo(): void {
    if (config('cleanup_sample_video_done') === '1') {
        return;
    }
    try {
        $pdo = getDB();
        $pdo->exec("DELETE FROM midia WHERE url_ou_caminho LIKE '%dQw4w9WgXcQ%'");
        $stmt = $pdo->prepare("INSERT INTO configuracoes (chave, valor, label) VALUES ('cleanup_sample_video_done', '1', 'Limpeza vídeo exemplo') ON DUPLICATE KEY UPDATE valor = '1'");
        $stmt->execute();
        configRefresh();
    } catch (Exception $e) {
        // Nunca interromper o carregamento da página
    }
}

// ── URLs, Assets & Imagens Institucionais ────────────────────

/**
 * Prefixo da aplicação: '/atlas' no XAMPP local, '' em produção (raiz do domínio).
 */
function base_path(): string {
    static $base = null;
    if ($base === null) {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = (strpos($script, '/atlas/') === 0) ? '/atlas' : '';
    }
    return $base;
}

function url(string $caminho = ''): string {
    // URLs absolutas (YouTube, CDN, etc.) passam sem alteração
    if (preg_match('#^(https?:)?//#i', $caminho)) {
        return $caminho;
    }
    $base = base_path();
    // Caminhos antigos gravados na BD com /atlas/ — normalizar antes de aplicar o prefixo
    if (strpos($caminho, '/atlas/') === 0) {
        $caminho = substr($caminho, 6);
    }
    $caminhoLimpo = '/' . ltrim($caminho, '/');
    if ($caminhoLimpo === '/') {
        return $base ? $base . '/' : '/';
    }
    return $base . $caminhoLimpo;
}

function assetUrl(string $caminho): string {
    if (preg_match('#^(https?:)?//#i', $caminho)) {
        return $caminho;
    }
    $rel = $caminho;
    if (strpos($rel, '/atlas/') === 0) {
        $rel = substr($rel, 6);
    }
    $relLimpo = ltrim(parse_url($rel, PHP_URL_PATH) ?? $rel, '/');
    $absFile = __DIR__ . '/../' . $relLimpo;
    $resolved = url('/' . $relLimpo);
    if (is_file($absFile)) {
        $mtime = @filemtime($absFile);
        if ($mtime) {
            return $resolved . '?v=' . $mtime;
        }
    }
    return $resolved;
}

function imagemSite(string $chaveConfig, string $fallbackAsset): string {
    $val = trim(config($chaveConfig));
    if ($val !== '') {
        if (preg_match('#^(https?:)?//#i', $val)) {
            return $val;
        }
        $rel = strpos($val, '/atlas/') === 0 ? substr($val, 6) : $val;
        $absFile = __DIR__ . '/../' . ltrim($rel, '/');
        if (is_file($absFile)) {
            return assetUrl($rel);
        }
    }
    return assetUrl($fallbackAsset);
}

// ── Vídeos (Embed & Miniaturas) ──────────────────────────────

function normalizarVideoEmbed(string $url): string {
    $url = trim($url);
    if ($url === '') return '';

    // Já é embed do YouTube — preservar parâmetros existentes (ex: autoplay/loop)
    if (preg_match('#^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([a-zA-Z0-9_-]{11})(\?.*)?$#i', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1] . ($m[2] ?? '');
    }
    // watch?v=ID, youtu.be/ID, shorts/ID
    if (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/)|youtu\.be/)([a-zA-Z0-9_-]{11})#i', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    // Vimeo
    if (preg_match('#^https?://(?:www\.)?vimeo\.com/(?:video/)?(\d+)#i', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }

    return $url;
}

function youtubeThumbnail(string $url): ?string {
    if (preg_match('#(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?(?:.*&)?v=|shorts/|live/)|youtu\.be/)([a-zA-Z0-9_-]{11})#i', $url, $m)) {
        return 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
    }
    return null;
}

// ── Upload & Limpeza de Ficheiros ────────────────────────────

function uploadImagem(array $ficheiro, string $pasta): string|false {
    $extensoesPermitidas = ['jpg','jpeg','png','webp','gif'];
    $mimesPermitidos     = ['image/jpeg','image/png','image/webp','image/gif'];
    $tamanhoMaximo       = 5 * 1024 * 1024; // 5MB

    if (($ficheiro['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return false;
    if (($ficheiro['size'] ?? 0) > $tamanhoMaximo || ($ficheiro['size'] ?? 0) <= 0) return false;
    if (empty($ficheiro['tmp_name']) || !is_uploaded_file($ficheiro['tmp_name'])) return false;

    $extensao = strtolower(pathinfo($ficheiro['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($extensao, $extensoesPermitidas, true)) return false;

    // Verificação real de imagem (bloqueia ficheiros disfarçados)
    $imgInfo = @getimagesize($ficheiro['tmp_name']);
    if ($imgInfo === false) return false;

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $ficheiro['tmp_name']) : false;
        if ($finfo) finfo_close($finfo);
        if (!$mime || !in_array($mime, $mimesPermitidos, true)) return false;
    }

    $pastaLimpa = preg_replace('/[^a-z0-9_-]/i', '', $pasta);
    $dirUpload  = __DIR__ . '/../uploads/' . $pastaLimpa . '/';
    if (!is_dir($dirUpload)) mkdir($dirUpload, 0755, true);

    $nomeUnico = uniqid('atlas_', true) . '.' . $extensao;
    $caminho   = $dirUpload . $nomeUnico;

    if (move_uploaded_file($ficheiro['tmp_name'], $caminho)) {
        // Guardado sem prefixo de pasta; url() adiciona /atlas em ambiente local
        return '/uploads/' . $pastaLimpa . '/' . $nomeUnico;
    }
    return false;
}

function apagarUpload(?string $caminho): void {
    if (!$caminho) return;
    $rel = trim($caminho);
    if (strpos($rel, '/atlas/') === 0) {
        $rel = substr($rel, 6);
    }
    if (strpos($rel, '/uploads/') !== 0) {
        return;
    }
    $uploadsRoot = realpath(__DIR__ . '/../uploads');
    $alvoReal    = realpath(__DIR__ . '/..' . $rel);
    if ($uploadsRoot && $alvoReal && strpos($alvoReal, $uploadsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($alvoReal)) {
        @unlink($alvoReal);
    }
}

// ── Paginação ────────────────────────────────────────────────

function paginar(int $total, int $porPagina, int $paginaActual): array {
    $totalPaginas = max(1, (int)ceil($total / max(1, $porPagina)));
    if ($total === 0) $totalPaginas = 0;
    $offset = ($paginaActual - 1) * $porPagina;
    return [
        'total'        => $total,
        'por_pagina'   => $porPagina,
        'pagina_actual'=> $paginaActual,
        'total_paginas'=> $totalPaginas,
        'offset'       => max(0, $offset),
        'tem_anterior' => $paginaActual > 1,
        'tem_proximo'  => $paginaActual < $totalPaginas,
    ];
}

// ── Flash Messages ───────────────────────────────────────────

function flashMensagem(string $tipo, string $mensagem): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function obterFlash(): array|null {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
