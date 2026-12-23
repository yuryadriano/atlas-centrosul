<?php
/**
 * Atlas Centro Sul — Footer Global
 */
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';
$logoFooterUrl = imagemSite('img_logo', '/assets/img/logo.png');
$nifEmpresa    = trim(config('empresa_nif', ''));
$mostrarNif    = $nifEmpresa !== '' && strtolower($nifEmpresa) !== 'nif da empresa';
$provinciaLbl  = trim(config('provincia', 'Huambo'));
$provinciaCurta = preg_replace('/^Prov[ií]ncia\s+d[eao]\s+/iu', '', $provinciaLbl) ?: 'Huambo';
$paisLbl       = trim(config('pais', 'Angola')) ?: 'Angola';
?>
<!-- Contact Strip -->
<section class="contact-strip">
    <div class="container">
        <div class="contact-strip-inner">
            <div>
                <h2>Pronto para trabalhar connosco?</h2>
                <p>Entre em contacto e descubra como a <?= htmlspecialchars(config('site_nome', 'Atlas Centro Sul')) ?> pode criar valor para si.</p>
            </div>
            <a href="<?= url('/contacto') ?>" class="btn btn-gold">Falar Connosco →</a>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <!-- Marca -->
            <div class="footer-brand">
                <img src="<?= htmlspecialchars($logoFooterUrl) ?>" alt="<?= htmlspecialchars(config('site_nome', 'Atlas Centro Sul')) ?>">
                <p><?= htmlspecialchars(truncar(config('sobre_resumo', 'A Atlas Centro Sul é uma empresa angolana multissectorial dedicada a criar valor em múltiplos sectores da economia nacional.'), 140)) ?></p>
                <div class="footer-socials">
                    <?php if (config('facebook')): ?>
                    <a href="<?= htmlspecialchars(config('facebook')) ?>" target="_blank" rel="noopener" class="social-btn" title="Facebook">f</a>
                    <?php endif; ?>
                    <?php if (config('instagram')): ?>
                    <a href="<?= htmlspecialchars(config('instagram')) ?>" target="_blank" rel="noopener" class="social-btn" title="Instagram">in</a>
                    <?php endif; ?>
                    <?php if (config('linkedin')): ?>
                    <a href="<?= htmlspecialchars(config('linkedin')) ?>" target="_blank" rel="noopener" class="social-btn" title="LinkedIn">li</a>
                    <?php endif; ?>
                    <?php if (config('youtube')): ?>
                    <a href="<?= htmlspecialchars(config('youtube')) ?>" target="_blank" rel="noopener" class="social-btn" title="YouTube">▶</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Serviços -->
            <div>
                <p class="footer-heading">Serviços</p>
                <ul class="footer-links">
                    <li><a href="<?= url('/servicos/energia-industria') ?>"><?= htmlspecialchars(iconeCategoria('energia-industria') . ' ' . labelCategoria('energia-industria')) ?></a></li>
                    <li><a href="<?= url('/servicos/saude-bem-estar') ?>"><?= htmlspecialchars(iconeCategoria('saude-bem-estar') . ' ' . labelCategoria('saude-bem-estar')) ?></a></li>
                    <li><a href="<?= url('/servicos/agronegocio') ?>"><?= htmlspecialchars(iconeCategoria('agronegocio') . ' ' . labelCategoria('agronegocio')) ?></a></li>
                    <li><a href="<?= url('/servicos/comercio-investimentos') ?>"><?= htmlspecialchars(iconeCategoria('comercio-investimentos') . ' ' . labelCategoria('comercio-investimentos')) ?></a></li>
                </ul>
            </div>

            <!-- Navegação -->
            <div>
                <p class="footer-heading">Empresa</p>
                <ul class="footer-links">
                    <li><a href="<?= url('/sobre') ?>">Sobre Nós</a></li>
                    <li><a href="<?= url('/blog') ?>">Blog & Notícias</a></li>
                    <li><a href="<?= url('/galeria') ?>">Galeria</a></li>
                    <li><a href="<?= url('/contacto') ?>">Contacto</a></li>
                </ul>
            </div>

            <!-- Contacto -->
            <div>
                <p class="footer-heading">Contacto</p>
                <div class="footer-contact-item">
                    <span class="icon">📍</span>
                    <span><?= htmlspecialchars(config('morada', 'Bairro São João, Rua Principal, junto à Escola 103')) ?>, <?= htmlspecialchars(config('municipio', 'Município de Huambo')) ?>, <?= htmlspecialchars($provinciaLbl) ?></span>
                </div>
                <?php if (config('telefone_1')): ?>
                <div class="footer-contact-item">
                    <span class="icon">📞</span>
                    <a href="tel:<?= preg_replace('/\s+/', '', config('telefone_1')) ?>" style="color:rgba(255,255,255,.6);">
                        <?= htmlspecialchars(config('telefone_1')) ?>
                    </a>
                </div>
                <?php endif; ?>
                <?php if (config('email_geral')): ?>
                <div class="footer-contact-item">
                    <span class="icon">✉️</span>
                    <a href="mailto:<?= htmlspecialchars(config('email_geral')) ?>" style="color:rgba(255,255,255,.6);">
                        <?= htmlspecialchars(config('email_geral')) ?>
                    </a>
                </div>
                <?php endif; ?>
                <?php if (config('whatsapp')): ?>
                <div class="footer-contact-item">
                    <span class="icon">💬</span>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', config('whatsapp')) ?>" target="_blank" rel="noopener" style="color:rgba(255,255,255,.6);">
                        WhatsApp
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© <?= date('Y') ?> <?= htmlspecialchars(config('empresa_nome', 'Atlas Centro Sul — Comércio e Serviços, Lda')) ?><?php if ($mostrarNif): ?> · NIF: <?= htmlspecialchars($nifEmpresa) ?><?php endif; ?>. Todos os direitos reservados.
                · <a href="<?= url('/admin/login.php') ?>" style="color: inherit; text-decoration: none; opacity: 0.4; transition: opacity 0.3s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0.4">Acesso Restrito</a>
            </p>
            <p><?= htmlspecialchars($provinciaCurta . ', ' . $paisLbl) ?></p>
        </div>
    </div>
</footer>

<!-- Modal Global de Vídeo (Responsivo 16:9) -->
<div id="videoModal" class="video-modal" role="dialog" aria-modal="true" aria-label="Reprodutor de vídeo" style="display:none;">
    <div class="video-modal-inner">
        <button type="button" class="modal-close-btn" onclick="fecharVideo()" aria-label="Fechar vídeo">✕</button>
        <div class="video-modal-box">
            <iframe id="videoFrame" frameborder="0" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        </div>
        <p id="videoModalTitle" class="video-modal-title"></p>
    </div>
</div>

<!-- Lightbox Global de Fotos -->
<div id="photoLightbox" class="lightbox-modal" role="dialog" aria-modal="true" aria-label="Visualizador de fotografia" style="display:none;">
    <button type="button" class="modal-close-btn lightbox-close" onclick="fecharLightbox()" aria-label="Fechar imagem">✕</button>
    <button type="button" class="lightbox-nav lightbox-prev" onclick="navegarLightbox(-1)" aria-label="Anterior">‹</button>
    <div class="lightbox-content">
        <img id="lightboxImg" src="" alt="">
        <div class="lightbox-caption">
            <span id="lightboxCategory" class="media-card-cat"></span>
            <h3 id="lightboxTitle"></h3>
            <p id="lightboxDesc"></p>
            <span id="lightboxCounter" class="lightbox-counter"></span>
        </div>
    </div>
    <button type="button" class="lightbox-nav lightbox-next" onclick="navegarLightbox(1)" aria-label="Seguinte">›</button>
</div>

<script src="<?= assetUrl('/assets/js/main.js') ?>"></script>
</body>
</html>
