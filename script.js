// Fonction pour réserver une chambre
function bookRoom(roomId) {
    const checkIn = prompt('Date d\'arrivée (YYYY-MM-DD):');
    const checkOut = prompt('Date de départ (YYYY-MM-DD):');
    const personnes = prompt('Nombre de personnes (1-4):', '1');

    if (checkIn && checkOut && personnes) {
        window.location.href = `booking.php?room_id=${roomId}&check_in=${checkIn}&check_out=${checkOut}&personnes=${personnes}`;
    }
}

// Smooth scrolling pour les liens de navigation
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Navbar scroll effect
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 100) {
        navbar.style.background = 'rgba(102, 126, 234, 0.95)';
        navbar.style.backdropFilter = 'blur(10px)';
    } else {
        navbar.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
        navbar.style.backdropFilter = 'none';
    }
});

// Date picker pour éviter les dates passées
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.min = today;

        // Check-out minimum = check-in + 1 jour
        input.addEventListener('change', function() {
            const checkOut = document.querySelector('input[name="check_out"]');
            if (this.name === 'check_in' && checkOut) {
                const tomorrow = new Date(new Date(this.value).getTime() + 86400000).toISOString().split('T')[0];
                checkOut.min = tomorrow;
                checkOut.value = tomorrow;
            }
        });
    });
});

// Confirmation de suppression
document.querySelectorAll('.btn-danger').forEach(btn => {
    btn.addEventListener('click', function(e) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer?')) {
            e.preventDefault();
        }
    });
});

// Animation des cards au scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.room-card, .booking-item, .stat-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(el);
});