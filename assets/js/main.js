/**
 * Atlas Centro Sul — JavaScript Principal v3
 */

// ── NAVBAR SCROLL (glass effect) ─────────────────────────
const navbar = document.getElementById('navbar');
if (navbar) {
    const updateNav = () => {
        if (window.scrollY > 40) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    };
    window.addEventListener('scroll', updateNav, { passive: true });
    updateNav();
}

// ── MOBILE MENU ──────────────────────────────────────────
const navToggle = document.getElementById('navToggle');
const navLinks  = document.getElementById('navLinks');

if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
        navLinks.classList.toggle('open');
        const isOpen = navLinks.classList.contains('open');
        navToggle.setAttribute('aria-expanded', isOpen);
        const spans = navToggle.querySelectorAll('span');
        if (isOpen) {
            spans[0].style.transform = 'rotate(45deg) translateY(7px)';
            spans[1].style.opacity   = '0';
            spans[1].style.transform = 'scaleX(0)';
            spans[2].style.transform = 'rotate(-45deg) translateY(-7px)';
        } else {
            spans[0].style.transform = '';
            spans[1].style.opacity   = '';
            spans[1].style.transform = '';
            spans[2].style.transform = '';
        }
    });

    document.addEventListener('click', (e) => {
        if (navbar && !navbar.contains(e.target) && navLinks.classList.contains('open')) {
            navLinks.classList.remove('open');
            const spans = navToggle.querySelectorAll('span');
            spans[0].style.transform = '';
            spans[1].style.opacity   = '';
            spans[1].style.transform = '';
            spans[2].style.transform = '';
        }
    });
}

// ── SCROLL REVEAL (IntersectionObserver) ─────────────────
const revealTargets = document.querySelectorAll(
    '.pilar-card, .eco-card, .news-card, .news-carousel-wrapper, ' +
    '.feature-card, .value-card, .media-card, .gallery-item, .contact-info-card, ' +
    '.about-grid, .stat-item'
);

if (revealTargets.length && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                const delay = Number(entry.target.dataset.revealDelay || 0);
                setTimeout(() => {
                    entry.target.classList.add('visible');
                    entry.target.style.opacity   = '1';
                    entry.target.style.transform = 'translateY(0)';
                }, delay);
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

    revealTargets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top > window.innerHeight) {
            el.style.opacity    = '0';
            el.style.transform  = 'translateY(20px)';
            el.style.transition = 'opacity 0.5s cubic-bezier(.16,1,.3,1), transform 0.5s cubic-bezier(.16,1,.3,1)';
            const siblings = el.parentElement ? el.parentElement.children : [];
            const siblingIndex = Array.from(siblings).indexOf(el);
            if (siblingIndex >= 0 && siblingIndex < 6) {
                el.dataset.revealDelay = siblingIndex * 60;
            }
            revealObserver.observe(el);
        }
    });
}

// ── VIDEO MODAL (16:9 responsivo) ────────────────────────
function abrirVideo(url, titulo) {
    const modal   = document.getElementById('videoModal');
    const frame   = document.getElementById('videoFrame');
    const titleEl = document.getElementById('videoModalTitle');
    if (!modal || !frame || !url) return;
    const sep = url.includes('?') ? '&' : '?';
    frame.src = url + sep + 'autoplay=1';
    if (titleEl) titleEl.textContent = titulo || '';
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function fecharVideo() {
    const modal = document.getElementById('videoModal');
    const frame = document.getElementById('videoFrame');
    if (!modal || !frame) return;
    frame.src = '';
    modal.style.display = 'none';
    document.body.style.overflow = '';
}

const videoModal = document.getElementById('videoModal');
if (videoModal) {
    videoModal.addEventListener('click', (e) => {
        if (e.target === videoModal) fecharVideo();
    });
}

// ── PHOTO LIGHTBOX (Galeria, Home & Serviços) ────────────
let lightboxItems = [];
let lightboxIndex = 0;

function atualizarLightbox() {
    const item = lightboxItems[lightboxIndex];
    if (!item) return;
    const img     = document.getElementById('lightboxImg');
    const title   = document.getElementById('lightboxTitle');
    const cat     = document.getElementById('lightboxCategory');
    const desc    = document.getElementById('lightboxDesc');
    const counter = document.getElementById('lightboxCounter');
    const prevBtn = document.querySelector('.lightbox-prev');
    const nextBtn = document.querySelector('.lightbox-next');

    if (img) {
        img.src = item.dataset.src || '';
        img.alt = item.dataset.title || '';
    }
    if (title) title.textContent = item.dataset.title || '';
    if (cat)   cat.textContent   = item.dataset.category || '';
    if (desc) {
        desc.textContent = item.dataset.desc || '';
        desc.style.display = item.dataset.desc ? '' : 'none';
    }
    if (counter) counter.textContent = lightboxItems.length > 1 ? `${lightboxIndex + 1} / ${lightboxItems.length}` : '';
    const showNav = lightboxItems.length > 1;
    if (prevBtn) prevBtn.style.display = showNav ? 'flex' : 'none';
    if (nextBtn) nextBtn.style.display = showNav ? 'flex' : 'none';
}

function abrirLightbox(el) {
    const modal = document.getElementById('photoLightbox');
    if (!modal || !el) return;
    const group = el.dataset.lightboxGroup || 'default';
    lightboxItems = Array.from(document.querySelectorAll(`[data-lightbox-group="${group}"]`));
    lightboxIndex = Math.max(0, lightboxItems.indexOf(el));
    atualizarLightbox();
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function navegarLightbox(dir) {
    if (lightboxItems.length < 2) return;
    lightboxIndex = (lightboxIndex + dir + lightboxItems.length) % lightboxItems.length;
    atualizarLightbox();
}

function fecharLightbox() {
    const modal = document.getElementById('photoLightbox');
    const img   = document.getElementById('lightboxImg');
    if (!modal) return;
    modal.style.display = 'none';
    if (img) img.src = '';
    document.body.style.overflow = '';
}

const photoLightbox = document.getElementById('photoLightbox');
if (photoLightbox) {
    photoLightbox.addEventListener('click', (e) => {
        if (e.target === photoLightbox) fecharLightbox();
    });
}

document.addEventListener('keydown', (e) => {
    const lbOpen = photoLightbox && photoLightbox.style.display === 'flex';
    const vmOpen = videoModal && videoModal.style.display === 'flex';
    if (e.key === 'Escape') {
        if (vmOpen) fecharVideo();
        if (lbOpen) fecharLightbox();
    } else if (lbOpen && e.key === 'ArrowLeft') {
        navegarLightbox(-1);
    } else if (lbOpen && e.key === 'ArrowRight') {
        navegarLightbox(1);
    }
});

// ── SMOOTH COUNTER ────────────────────────────────────────
function animarContador(el) {
    const target = parseFloat(el.dataset.target || el.textContent);
    if (isNaN(target) || target > 10000) return;
    let current = 0;
    const step  = Math.max(target / 40, 1);
    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            el.textContent = el.dataset.suffix ? target + el.dataset.suffix : target;
            clearInterval(timer);
        } else {
            el.textContent = Math.ceil(current);
        }
    }, 40);
}

const counters = document.querySelectorAll('.counter');
if (counters.length && 'IntersectionObserver' in window) {
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                animarContador(e.target);
                counterObserver.unobserve(e.target);
            }
        });
    }, { threshold: 0.5 });
    counters.forEach(el => counterObserver.observe(el));
}

// ── FLASH MESSAGE AUTO-DISMISS ────────────────────────────
document.querySelectorAll('.alert-success').forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-8px)';
        setTimeout(() => alert.remove(), 500);
    }, 5500);
});

// ── FORM SUBMIT LOADING (apenas POST) ─────────────────────
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function () {
        if ((this.getAttribute('method') || 'get').toUpperCase() !== 'POST') return;
        const btn = this.querySelector('[type="submit"]');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.textContent = '⏳ A processar...';
        }
    });
});
