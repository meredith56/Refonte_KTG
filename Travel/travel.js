


/* CONSTANTES & SÉLECTEURS DOM */
   
const menuBtn    = document.getElementById('menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
const header     = document.querySelector('header');
const contactForm = document.getElementById('contact-form');
const toast      = document.getElementById('toast');


/* MENU MOBILE — ouverture / fermeture */
    
if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', () => {
        const isOpen = mobileMenu.classList.toggle('open');
        const icon   = menuBtn.querySelector('i');

        if (icon) {
            icon.classList.toggle('fa-bars',  !isOpen);
            icon.classList.toggle('fa-times',  isOpen);
        }

        /* Accessibilité */
        menuBtn.setAttribute('aria-expanded', String(isOpen));
    });

    /* Fermer le menu si on clique en dehors */
    document.addEventListener('click', (e) => {
        if (!menuBtn.contains(e.target) && !mobileMenu.contains(e.target)) {
            mobileMenu.classList.remove('open');
            const icon = menuBtn.querySelector('i');
            if (icon) {
                icon.classList.add('fa-bars');
                icon.classList.remove('fa-times');
            }
            menuBtn.setAttribute('aria-expanded', 'false');
        }
    });
}


/*HEADER — ombre dynamique au scroll*/
   
if (header) {
    window.addEventListener('scroll', () => {
        header.classList.toggle('shadow-lg', window.scrollY > 10);
    }, { passive: true });
}

/*SCROLL REVEAL — animation d'apparition au défilement */
   
(function initReveal() {
    const reveals = document.querySelectorAll('.reveal');
    if (!reveals.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    reveals.forEach(el => observer.observe(el));
})();


/* NAVIGATION ACTIVE — mettre en évidence la page courante*/ 
    
(function setActiveNav() {
    const currentPage = window.location.pathname.split('/').pop() || 'home.html';
    const navLinks    = document.querySelectorAll('.nav-link');

    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage) {
            link.classList.add('nav-active');
        } else {
            link.classList.remove('nav-active');
        }
    });
})();


/* SMOOTH SCROLL — ancres internes (#section)*/
   
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            e.preventDefault();
            const headerHeight = header ? header.offsetHeight : 0;
            const top = target.getBoundingClientRect().top + window.scrollY - headerHeight - 20;
            window.scrollTo({ top, behavior: 'smooth' });

            /* Fermer le menu mobile si ouvert */
            if (mobileMenu && mobileMenu.classList.contains('open')) {
                mobileMenu.classList.remove('open');
                const icon = menuBtn ? menuBtn.querySelector('i') : null;
                if (icon) {
                    icon.classList.add('fa-bars');
                    icon.classList.remove('fa-times');
                }
            }
        }
    });
});


/* TOAST NOTIFICATION — affichage de messages*/
    
/**
 * Affiche un toast à l'écran.
 * @param {string}  message  - Texte à afficher
 * @param {'success'|'error'|'info'} type
 */
function showToast(message, type = 'success') {
    /* Créer le toast dynamiquement s'il n'existe pas */
    let toastEl = document.getElementById('toast');
    if (!toastEl) {
        toastEl = document.createElement('div');
        toastEl.id = 'toast';
        toastEl.style.cssText = `
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 9999;
            max-width: 360px;
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.875rem;
            font-weight: 500;
            color: #fff;
            box-shadow: 0 8px 32px rgba(0,0,0,.18);
            display: flex;
            align-items: center;
            gap: .75rem;
            opacity: 0;
            transform: translateY(20px);
            transition: opacity .35s ease, transform .35s ease;
            pointer-events: none;
        `;
        document.body.appendChild(toastEl);
    }

    const colors = {
        success : '#3eb489',
        error   : '#ef4444',
        info    : '#1a3a8f',
    };
    const icons = {
        success : 'fa-circle-check',
        error   : 'fa-circle-xmark',
        info    : 'fa-circle-info',
    };

    toastEl.style.background = colors[type] || colors.info;
    toastEl.innerHTML = `
        <i class="fa-solid ${icons[type] || icons.info}"></i>
        <span>${message}</span>
    `;

    /* Afficher */
    requestAnimationFrame(() => {
        toastEl.style.opacity  = '1';
        toastEl.style.transform = 'translateY(0)';
    });

    /* Masquer après 4 s */
    clearTimeout(toastEl._hideTimer);
    toastEl._hideTimer = setTimeout(() => {
        toastEl.style.opacity  = '0';
        toastEl.style.transform = 'translateY(20px)';
    }, 4000);
}


/*  VALIDATION FORMULAIRE — helpers */
 /**
 * Valide une adresse email.
 * @param {string} email
 * @returns {boolean}
 */
function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim());
}

/**
 * Affiche ou efface un message d'erreur sous un champ.
 * @param {HTMLElement} field
 * @param {string|null} message  - null = effacer l'erreur
 */
function setFieldError(field, message) {
    const wrapper  = field.closest('.form-field') || field.parentElement;
    let   errorEl  = wrapper.querySelector('.field-error');

    if (message) {
        field.classList.add('border-red-400');
        field.classList.remove('border-gray-200');

        if (!errorEl) {
            errorEl = document.createElement('p');
            errorEl.className = 'field-error text-red-500 text-xs mt-1';
            wrapper.appendChild(errorEl);
        }
        errorEl.textContent = message;
    } else {
        field.classList.remove('border-red-400');
        field.classList.add('border-gray-200');
        if (errorEl) errorEl.remove();
    }
}

/**
 * Valide tout le formulaire de contact.
 * @param {HTMLFormElement} form
 * @returns {boolean}
 */
function validateContactForm(form) {
    let valid = true;

    const nom     = form.querySelector('#Nomcomp');
    const email   = form.querySelector('#Email');
    const message = form.querySelector('#Message');

    /* Nom */
    if (!nom || nom.value.trim().length < 2) {
        setFieldError(nom, 'Veuillez entrer votre nom complet (min. 2 caractères).');
        valid = false;
    } else {
        setFieldError(nom, null);
    }

    /* Email */
    if (!email || !isValidEmail(email.value)) {
        setFieldError(email, 'Adresse email invalide.');
        valid = false;
    } else {
        setFieldError(email, null);
    }

    /* Message */
    if (!message || message.value.trim().length < 10) {
        setFieldError(message, 'Votre message doit contenir au moins 10 caractères.');
        valid = false;
    } else {
        setFieldError(message, null);
    }

    return valid;
}


/*FORMULAIRE CONTACT — soumission AJAX vers contact.php */
    
(function initContactForm() {
    const form = document.getElementById('contact-form');
    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        if (!validateContactForm(form)) {
            showToast('Veuillez corriger les erreurs du formulaire.', 'error');
            return;
        }

        /* Bouton en état de chargement */
        const submitBtn = form.querySelector('[type="submit"], button[data-submit]');
        const originalHTML = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                </svg>
                Envoi en cours…
            `;
        }

        const formData = new FormData(form);

        try {
            const response = await fetch('contact.php', {
                method : 'POST',
                body   : formData,
            });

            const result = await response.json();

            if (result.success) {
                showToast('Message envoyé avec succès ! Nous vous répondrons rapidement.', 'success');
                form.reset();
            } else {
                showToast(result.message || 'Une erreur est survenue. Veuillez réessayer.', 'error');
            }
        } catch (err) {
            console.error('Erreur réseau :', err);
            showToast('Impossible de contacter le serveur. Vérifiez votre connexion.', 'error');
        } finally {
            if (submitBtn) {
                submitBtn.disabled  = false;
                submitBtn.innerHTML = originalHTML;
            }
        }
    });
})();


/*  COMPTEUR ANIMÉ — chiffres clés dans le Hero*/
   
/**
 * Anime un compteur de 0 vers une valeur cible.
 * @param {HTMLElement} el
 * @param {number}      target
 * @param {number}      duration - en ms
 * @param {string}      suffix   - ex: '+', '%'
 */
function animateCounter(el, target, duration = 1800, suffix = '') {
    const start    = performance.now();
    const startVal = 0;

    function update(now) {
        const elapsed  = now - start;
        const progress = Math.min(elapsed / duration, 1);
        /* Easing ease-out */
        const eased    = 1 - Math.pow(1 - progress, 3);
        const current  = Math.round(startVal + (target - startVal) * eased);
        el.textContent = current.toLocaleString('fr-FR') + suffix;
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

(function initCounters() {
    const counters = document.querySelectorAll('[data-count]');
    if (!counters.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el     = entry.target;
                const target = parseInt(el.dataset.count, 10);
                const suffix = el.dataset.suffix || '';
                animateCounter(el, target, 1800, suffix);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(el => observer.observe(el));
})();


/*  BACK TO TOP — bouton remonter en haut*/
    
(function initBackToTop() {
    const btn = document.createElement('button');
    btn.id    = 'back-to-top';
    btn.setAttribute('aria-label', 'Retour en haut');
    btn.innerHTML = '<i class="fa-solid fa-chevron-up"></i>';
    btn.style.cssText = `
        position: fixed;
        bottom: 2rem;
        left: 2rem;
        z-index: 999;
        width: 44px;
        height: 44px;
        background: #1a3a8f;
        color: #fff;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 16px rgba(26,58,143,.3);
        opacity: 0;
        transform: translateY(16px);
        transition: opacity .3s, transform .3s, background .2s;
        pointer-events: none;
    `;
    document.body.appendChild(btn);

    window.addEventListener('scroll', () => {
        const show = window.scrollY > 400;
        btn.style.opacity        = show ? '1'    : '0';
        btn.style.transform      = show ? 'translateY(0)' : 'translateY(16px)';
        btn.style.pointerEvents  = show ? 'auto' : 'none';
    }, { passive: true });

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    btn.addEventListener('mouseenter', () => { btn.style.background = '#f97316'; });
    btn.addEventListener('mouseleave', () => { btn.style.background = '#1a3a8f'; });
})();


/* LAZY LOADING IMAGES — natif avec polyfill léger */
  
(function initLazyImages() {
    const images = document.querySelectorAll('img[data-src]');
    if (!images.length) return;

    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    obs.unobserve(img);
                }
            });
        });
        images.forEach(img => obs.observe(img));
    } else {
        /* Fallback pour anciens navigateurs */
        images.forEach(img => {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        });
    }
})();


/*  FILTRE DESTINATIONS (si page destinations)
    */
(function initDestFilter() {
    const filterBtns = document.querySelectorAll('[data-filter]');
    const destCards  = document.querySelectorAll('[data-category]');
    if (!filterBtns.length || !destCards.length) return;

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.filter;

            /* État actif du bouton */
            filterBtns.forEach(b => b.classList.remove('active-filter'));
            btn.classList.add('active-filter');

            /* Afficher / masquer les cartes */
            destCards.forEach(card => {
                const match = filter === 'all' || card.dataset.category === filter;
                card.style.display   = match ? '' : 'none';
                card.style.animation = match ? 'fadeIn .4s ease' : '';
            });
        });
    });
})();


/*  UTILITAIRES EXPORTS (module léger)
    */
window.KingTechTravel = {
    showToast,
    validateContactForm,
    animateCounter,
};