<?php
/**
 * Atlas Centro Sul — Formulário de Multimédia (Criar/Editar)
 */
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';
protegerRota();

$pdo  = getDB();
$id   = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
$item = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM midia WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) { header('Location: ' . base_path() . '/admin/midia.php'); exit; }
}

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarCSRFPost()) {
        $erros[] = 'Pedido inválido (sessão expirada). Recarregue a página e tente novamente.';
    } else {
        $titulo    = sanitizar($_POST['titulo'] ?? '');
        $descricao = sanitizar($_POST['descricao'] ?? '');
        $tipo      = sanitizar($_POST['tipo'] ?? 'foto');
        if (!in_array($tipo, ['foto', 'video'], true)) $tipo = 'foto';
        $categoria = sanitizar($_POST['categoria'] ?? 'geral');
        $destaque  = isset($_POST['destaque']) ? 1 : 0;
        $videoUrlRaw = trim($_POST['video_url'] ?? '');

        if (empty($titulo)) $erros[] = 'O título é obrigatório.';

        $caminhoAntigo = ($item && $item['tipo'] === 'foto') ? ($item['url_ou_caminho'] ?? null) : null;
        $urlOuCaminho  = $item['url_ou_caminho'] ?? null;
        $apagarAntigo  = false;

        if ($tipo === 'video') {
            if ($videoUrlRaw !== '') {
                $normalizado = normalizarVideoEmbed($videoUrlRaw);
                if (!filter_var($normalizado, FILTER_VALIDATE_URL)) {
                    $erros[] = 'O link do vídeo é inválido.';
                } else {
                    $urlOuCaminho = $normalizado;
                    if ($caminhoAntigo) $apagarAntigo = true;
                }
            } elseif (!$item || $item['tipo'] !== 'video' || empty($urlOuCaminho)) {
                $erros[] = 'Insira o link do vídeo.';
            }
        } else {
            if (!empty($_FILES['foto']['name'])) {
                $result = uploadImagem($_FILES['foto'], 'galeria');
                if ($result) {
                    $urlOuCaminho = $result;
                    if ($caminhoAntigo) $apagarAntigo = true;
                } else {
                    $erros[] = 'Imagem inválida. Use JPG, PNG, WebP ou GIF (máx. 5MB).';
                }
            } elseif (!$item || $item['tipo'] !== 'foto' || empty($urlOuCaminho)) {
                $erros[] = 'Selecione uma foto.';
            }
        }

        if (empty($erros)) {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE midia SET titulo=:titulo,descricao=:descricao,tipo=:tipo,url_ou_caminho=:url,categoria=:cat,destaque=:dest WHERE id=:id");
                $stmt->execute([':titulo'=>$titulo,':descricao'=>$descricao,':tipo'=>$tipo,':url'=>$urlOuCaminho,':cat'=>$categoria,':dest'=>$destaque,':id'=>$id]);
                if ($apagarAntigo && $caminhoAntigo && $caminhoAntigo !== $urlOuCaminho) {
                    apagarUpload($caminhoAntigo);
                }
                flashMensagem('success', 'Item de multimédia atualizado!');
            } else {
                $stmt = $pdo->prepare("INSERT INTO midia (titulo,descricao,tipo,url_ou_caminho,categoria,destaque) VALUES (:titulo,:descricao,:tipo,:url,:cat,:dest)");
                $stmt->execute([':titulo'=>$titulo,':descricao'=>$descricao,':tipo'=>$tipo,':url'=>$urlOuCaminho,':cat'=>$categoria,':dest'=>$destaque]);
                flashMensagem('success', 'Média adicionada com sucesso!');
            }
            header('Location: ' . base_path() . '/admin/midia.php');
            exit;
        }
    }
}

$categorias = ['energia-industria','saude-bem-estar','agronegocio','comercio-investimentos','geral'];
$tipo      = $_POST['tipo']      ?? ($item['tipo']      ?? 'foto');
$titulo    = $_POST['titulo']    ?? ($item['titulo']    ?? '');
$descricao = $_POST['descricao'] ?? ($item['descricao'] ?? '');
$categoria = $_POST['categoria'] ?? ($item['categoria'] ?? 'geral');
$destaque  = ($_SERVER['REQUEST_METHOD'] === 'POST') ? (isset($_POST['destaque']) ? 1 : 0) : ($item['destaque'] ?? 0);
$videoUrl  = $_POST['video_url'] ?? ($tipo === 'video' ? ($item['url_ou_caminho'] ?? '') : '');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $id ? 'Editar' : 'Adicionar' ?> Multimédia — Atlas Admin</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(imagemSite('img_logo', '/assets/img/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetUrl('/assets/css/admin.css') ?>">
</head>
<body>
<?php include __DIR__ . '/_sidebar.php'; ?>
<div class="main-wrapper">
    <header class="topbar">
        <div class="topbar-title"><?= $id ? 'Editar' : 'Adicionar' ?> Multimédia</div>
        <div class="topbar-right">
            <a href="<?= base_path() ?>/admin/midia.php" class="btn btn-outline btn-sm">← Voltar</a>
        </div>
    </header>

    <main class="content">
        <?php if (!empty($erros)): ?>
        <div class="alert alert-danger">
            <div><strong>⚠️ Atenção:</strong>
                <ul style="margin-top:6px;padding-left:16px;">
                    <?php foreach ($erros as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <?= campoCSRF() ?>
            <div class="admin-form-layout">

                <div class="card">
                    <div class="card-body" style="display:flex;flex-direction:column;gap:20px;">

                        <!-- Tipo -->
                        <div class="form-group" style="margin:0;">
                            <label>Tipo de Multimédia *</label>
                            <div style="display:flex;gap:12px;margin-top:8px;flex-wrap:wrap;">
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:12px 20px;border:2px solid var(--gray-200);border-radius:8px;flex:1;min-width:130px;transition:.2s;" id="lbl-foto">
                                    <input type="radio" name="tipo" value="foto" <?= $tipo === 'foto' ? 'checked' : '' ?> onchange="toggleTipo('foto')">
                                    <span>📷 Foto</span>
                                </label>
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:12px 20px;border:2px solid var(--gray-200);border-radius:8px;flex:1;min-width:130px;transition:.2s;" id="lbl-video">
                                    <input type="radio" name="tipo" value="video" <?= $tipo === 'video' ? 'checked' : '' ?> onchange="toggleTipo('video')">
                                    <span>🎥 Vídeo</span>
                                </label>
                            </div>
                        </div>

                        <!-- Upload Foto -->
                        <div id="campo-foto" style="<?= $tipo === 'video' ? 'display:none' : '' ?>">
                            <div class="form-group" style="margin:0;">
                                <label>Ficheiro de Imagem</label>
                                <?php if ($id && $item && $item['tipo'] === 'foto' && !empty($item['url_ou_caminho'])): ?>
                                <img src="<?= htmlspecialchars(url($item['url_ou_caminho'])) ?>" alt=""
                                     style="width:100%;height:200px;object-fit:cover;border-radius:8px;margin-bottom:10px;">
                                <?php endif; ?>
                                <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                                <p class="form-hint">JPG, PNG, WebP ou GIF — máx. 5MB</p>
                            </div>
                        </div>

                        <!-- URL Vídeo -->
                        <div id="campo-video" style="<?= $tipo === 'foto' ? 'display:none' : '' ?>">
                            <div class="form-group" style="margin:0;">
                                <label for="video_url">Link do Vídeo (YouTube / Vimeo)</label>
                                <input type="url" id="video_url" name="video_url" class="form-control"
                                       placeholder="https://www.youtube.com/watch?v=... ou https://youtu.be/..."
                                       value="<?= htmlspecialchars($videoUrl) ?>">
                                <p class="form-hint">Pode colar o link normal do YouTube, youtu.be, Shorts ou Vimeo — convertemos automaticamente para embed.</p>
                            </div>
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label for="titulo">Título *</label>
                            <input type="text" id="titulo" name="titulo" class="form-control"
                                   value="<?= htmlspecialchars($titulo) ?>" placeholder="Título descritivo..." required>
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label for="descricao">Descrição (Opcional)</label>
                            <textarea id="descricao" name="descricao" class="form-control" rows="3"
                                      placeholder="Breve descrição deste conteúdo..."><?= htmlspecialchars($descricao) ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Lateral -->
                <div style="display:flex;flex-direction:column;gap:20px;">
                    <div class="card">
                        <div class="card-header"><h2>⚙️ Definições</h2></div>
                        <div class="card-body" style="display:flex;flex-direction:column;gap:16px;">
                            <div class="form-group" style="margin:0;">
                                <label for="categoria">Categoria</label>
                                <select name="categoria" id="categoria" class="form-control">
                                    <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat ?>" <?= $categoria === $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(iconeCategoria($cat) . ' ' . labelCategoria($cat)) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                                <input type="checkbox" name="destaque" <?= $destaque ? 'checked' : '' ?>
                                       style="width:18px;height:18px;accent-color:var(--navy);">
                                <span style="font-weight:600;color:var(--navy);">⭐ Destaque na Home</span>
                            </label>
                            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                                💾 <?= $id ? 'Guardar' : 'Adicionar' ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>
<script>
function toggleTipo(tipo) {
    document.getElementById('campo-foto').style.display  = tipo === 'foto'  ? '' : 'none';
    document.getElementById('campo-video').style.display = tipo === 'video' ? '' : 'none';
}
</script>
</body>
</html>
