/*MENU HAMBURGER MOBILE*/
   const menuBtn    = document.getElementById(‘menu-btn’);
   const mobileMenu = document.getElementById(‘mobile-menu’);

menuBtn.addEventListener(‘click’, () => {
// Ouvre / ferme le menu
mobileMenu.classList.toggle(‘open’);

// Change l'icône bars
const icon = menuBtn.querySelector('i');
icon.classList.toggle('fa-bars');
icon.classList.toggle('fa-times');

});

// Ferme le menu si on clique en dehors
document.addEventListener(‘click’, (e) => {
if (!menuBtn.contains(e.target) && !mobileMenu.contains(e.target)) {
mobileMenu.classList.remove(‘open’);
const icon = menuBtn.querySelector(‘i’);
icon.classList.add(‘fa-bars’);
icon.classList.remove(‘fa-times’);
}
});

/*SCROLL REVEAL ANIMATION */

const reveals = document.querySelectorAll(’.reveal’);

const revealObserver = new IntersectionObserver((entries) => {
entries.forEach(entry => {
if (entry.isIntersecting) {
entry.target.classList.add(‘visible’);
revealObserver.unobserve(entry.target); // Animation une seule fois
}
});
}, {
threshold: 0.12,       // Déclenche quand 12% de l’élément est visible
rootMargin: ‘0px 0px -50px 0px’
});

reveals.forEach(el => revealObserver.observe(el));

/*STICKY HEADER SHADOW*/
const header = document.querySelector(‘header’);

window.addEventListener(‘scroll’, () => {
if (window.scrollY > 10) {
header.classList.add(‘shadow-lg’);
} else {
header.classList.remove(‘shadow-lg’);
}
});

/*PORTFOLIO IMAGE OVERLAY AU SURVOL*/
document.querySelectorAll(’.portfolio-img’).forEach(item => {
const label = item.querySelector(’.portfolio-label’);


item.addEventListener('mouseenter', () => {
    if (label) label.style.opacity = '1';
});

item.addEventListener('mouseleave', () => {
    if (label) label.style.opacity = '0';
});


});

/*FILTRE DU PORTFOLIO
Filtre les projets par catégorie (Tout, Branding, Web, Print, Social Media)*/
 
const filterBtns  = document.querySelectorAll(’[data-filter]’);
const portfolioItems = document.querySelectorAll(’[data-category]’);

filterBtns.forEach(btn => {
btn.addEventListener(‘click’, () => {
const filter = btn.getAttribute(‘data-filter’);


    // Met à jour le style du bouton actif
    filterBtns.forEach(b => {
        b.classList.remove('bg-royal', 'text-white');
        b.classList.add('border', 'border-gray-200', 'text-gray-600');
    });
    btn.classList.add('bg-royal', 'text-white');
    btn.classList.remove('border', 'border-gray-200', 'text-gray-600');

    // Filtre les items du portfolio
    portfolioItems.forEach(item => {
        const category = item.getAttribute('data-category');
        if (filter === 'tout' || category === filter) {
            item.style.display = 'block';
            // Petite animation d'apparition
            item.style.opacity = '0';
            item.style.transform = 'scale(0.95)';
            setTimeout(() => {
                item.style.transition = 'opacity .3s ease, transform .3s ease';
                item.style.opacity = '1';
                item.style.transform = 'scale(1)';
            }, 50);
        } else {
            item.style.display = 'none';
        }
    });
});


});

/*. COMPTEUR ANIMÉ DES STATISTIQUES
Anime les chiffres dans la section Hero et À Propos/*

function animateCounter(el, target, suffix = ‘’, duration = 2000) {
let start    = 0;
const step   = Math.ceil(target / (duration / 16)); // 60fps
const timer  = setInterval(() => {
start += step;
if (start >= target) {
el.textContent = target + suffix;
clearInterval(timer);
} else {
el.textContent = start + suffix;
}
}, 16);
}

// Lance les compteurs quand les stats entrent dans le viewport
const statEls = document.querySelectorAll(’[data-count]’);

const counterObserver = new IntersectionObserver((entries) => {
entries.forEach(entry => {
if (entry.isIntersecting) {
const el     = entry.target;
const target = parseInt(el.getAttribute(‘data-count’));
const suffix = el.getAttribute(‘data-suffix’) || ‘’;
animateCounter(el, target, suffix);
counterObserver.unobserve(el);
}
});
}, { threshold: 0.5 });

statEls.forEach(el => counterObserver.observe(el));

/* . VALIDATION DU FORMULAIRE CONTACT (côté client)
Vérifie les champs avant d’envoyer vers PHP*/

const contactForm = document.getElementById(‘contact-form’);

if (contactForm) {
contactForm.addEventListener(‘submit’, async (e) => {
e.preventDefault(); // Bloque l’envoi natif


    // Récupération des champs
    const nom     = document.getElementById('Nomcomp').value.trim();
    const email   = document.getElementById('Email').value.trim();
    const service = document.getElementById('Formation').value.trim();
    const message = document.getElementById('Message').value.trim();

    // Réinitialise les erreurs
    clearErrors();

    let valid = true;

    // Validation nom
    if (nom.length < 2) {
        showError('Nomcomp', 'Veuillez entrer votre nom complet.');
        valid = false;
    }

    // Validation email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showError('Email', 'Veuillez entrer une adresse email valide.');
        valid = false;
    }

    // Validation service
    if (service.length < 2) {
        showError('Formation', 'Veuillez indiquer le service souhaité.');
        valid = false;
    }

    // Validation message
    if (message.length < 10) {
        showError('Message', 'Votre message doit contenir au moins 10 caractères.');
        valid = false;
    }

    // Si tout est valide → envoi vers PHP
    if (valid) {
        const submitBtn = contactForm.querySelector('button[type="submit"]');
        submitBtn.disabled  = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi en cours...';

        try {
            const formData = new FormData(contactForm);

            const response = await fetch('send_mail.php', {
                method: 'POST',
                body:   formData,
            });

            const result = await response.json();

            if (result.success) {
                showSuccessMessage('✅ Votre message a bien été envoyé ! Nous vous répondrons dans les 24h.');
                contactForm.reset();
            } else {
                showSuccessMessage('❌ Une erreur est survenue. Veuillez réessayer.', 'error');
            }

        } catch (err) {
            showSuccessMessage('❌ Erreur de connexion. Vérifiez votre réseau.', 'error');
        } finally {
            submitBtn.disabled  = false;
            submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Envoyer ma demande';
        }
    }
});


}

// Affiche un message d’erreur sous un champ
function showError(fieldId, message) {
const field = document.getElementById(fieldId);
if (!field) return;


field.classList.add('border-red-400');

const errorEl    = document.createElement('p');
errorEl.className = 'text-red-500 text-xs mt-1 error-msg';
errorEl.textContent = message;
field.parentElement.appendChild(errorEl);


}

// Supprime toutes les erreurs affichées
function clearErrors() {
document.querySelectorAll(’.error-msg’).forEach(el => el.remove());
document.querySelectorAll(’.border-red-400’).forEach(el => {
el.classList.remove(‘border-red-400’);
});
}

// Affiche un message de succès ou d’erreur global
function showSuccessMessage(text, type = ‘success’) {
const existing = document.getElementById(‘form-alert’);
if (existing) existing.remove();


const alert       = document.createElement('div');
alert.id          = 'form-alert';
alert.className   = `mt-4 p-4 rounded-xl text-sm font-medium ${
    type === 'success'
        ? 'bg-green-50 text-green-700 border border-green-200'
        : 'bg-red-50 text-red-700 border border-red-200'
}`;
alert.textContent = text;

contactForm.appendChild(alert);

// Supprime l'alerte après 5 secondes
setTimeout(() => alert.remove(), 5000);


}

/* SMOOTH SCROLL POUR LES ANCRES
Navigation fluide vers les sections de la page */

document.querySelectorAll(‘a[href^=”#”]’).forEach(anchor => {
anchor.addEventListener(‘click’, (e) => {
e.preventDefault();
const target = document.querySelector(anchor.getAttribute(‘href’));
if (target) {
target.scrollIntoView({ behavior: ‘smooth’, block: ‘start’ });
}
});
});

/*BOUTON RETOUR EN HAUT (Back to Top)
Apparaît quand on scrolle de plus de 400px */


const backToTopBtn = document.createElement(‘button’);
backToTopBtn.id        = ‘back-to-top’;
backToTopBtn.innerHTML = ‘<i class="fa-solid fa-chevron-up"></i>’;
backToTopBtn.className = fixed bottom-6 right-6 z-50 w-12 h-12 rounded-full bg-royal text-white shadow-lg flex items-center justify-center opacity-0 pointer-events-none transition-all duration-300 hover:bg-royalLight hover:-translate-y-1;
document.body.appendChild(backToTopBtn);

window.addEventListener(‘scroll’, () => {
if (window.scrollY > 400) {
backToTopBtn.style.opacity       = ‘1’;
backToTopBtn.style.pointerEvents = ‘auto’;
} else {
backToTopBtn.style.opacity       = ‘0’;
backToTopBtn.style.pointerEvents = ‘none’;
}
});

backToTopBtn.addEventListener(‘click’, () => {
window.scrollTo({ top: 0, behavior: ‘smooth’ });
});

/*  NAV ACTIVE AU SCROLL
Met en surbrillance le lien de nav correspondant
à la section visible à l’écran */

const sections = document.querySelectorAll(‘section[id]’);
const navLinks = document.querySelectorAll(‘nav .nav-link’);

const navObserver = new IntersectionObserver((entries) => {
entries.forEach(entry => {
if (entry.isIntersecting) {
const id = entry.target.getAttribute(‘id’);
navLinks.forEach(link => {
link.classList.remove(‘nav-active’);
if (link.getAttribute(‘href’) === #${id}) {
link.classList.add(‘nav-active’);
}
});
}
});
}, {
threshold: 0.4
});

sections.forEach(section => navObserver.observe(section));