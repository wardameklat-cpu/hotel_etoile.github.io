<?php 
require_once 'database.php'; 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} // IMPORTANT: Ajouté pour les sessions

// Compter chambres disponibles
$chambres_dispo = $pdo->query("SELECT COUNT(*) FROM rooms WHERE statut='disponible'")->fetchColumn();

// Récupérer les types de chambres avec leurs comptes
$stmt_types = $pdo->prepare("
    SELECT type_chambre, COUNT(*) as count 
    FROM rooms 
    WHERE statut = 'disponible' 
    GROUP BY type_chambre
    ORDER BY type_chambre
");
$stmt_types->execute();
$types = $stmt_types->fetchAll(PDO::FETCH_ASSOC);

// S'assurer que $types est toujours un tableau
if (!$types) {
    $types = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hôtel Étoile — Réservation en ligne</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400;1,500&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <link rel="stylesheet" href="index.css">




</head>
<body>
    <!-- NAVBAR -->
    <nav id="navbar">
        <a class="nav-brand" href="index.php">
            <div class="logo-icon">🏨</div>
            <span class="logo-text">Hôtel Étoile</span>
        </a>
        <ul class="nav-links">
            <li><a href="#chambres">Chambres</a></li>
            <li><a href="#services">Services</a></li>
            <li><a href="#contact">Contact</a></li>
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="profile.php"><i class="fas fa-calendar-check"></i> Réservations</a></li>
                <?php if($_SESSION['role'] == 'admin'): ?>
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Admin</a></li>
                <?php endif; ?>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
            <?php else: ?>
                <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a></li>
                <li><a href="register.php"><i class="fas fa-user-plus"></i> S'inscrire</a></li>
            <?php endif; ?>
        </ul>
        <div class="nav-actions">
            <?php if(isset($_SESSION['user_id'])): ?>
                <div class="user-status">
                    <i class="fas fa-user-circle"></i>
                    <?= htmlspecialchars($_SESSION['nom']) ?>
                </div>
            <?php else: ?>
                <a class="btn-login" href="login.php">Se connecter</a>
                <a class="btn-signup" href="register.php">S'inscrire</a>
            <?php endif; ?>
        </div>
        <div class="hamburger" onclick="toggleMenu()">
            <span></span><span></span><span></span>
        </div>
    </nav>

    <!-- HERO -->
    <section class="hero" id="hero">
        <div class="hero-bg-pattern"></div>
        <div class="hero-glow"></div>
        <div class="hero-glow2"></div>
        <div class="hero-content">
            <div class="hero-eyebrow">✨ Bienvenue à Hôtel Étoile ✨</div>
            <h1>Un séjour<br/><em>inoubliable</em><br/>vous attend</h1>
            <p>Découvrez le confort et l'élégance au cœur de notre hôtel 5 étoiles. 
            <?php if(isset($_SESSION['user_id'])): ?>
                <br>Bienvenue <?= htmlspecialchars($_SESSION['nom']) ?> !
            <?php endif; ?>
            <?= $chambres_dispo ?> chambres disponibles pour votre prochain séjour.</p>
            <div class="hero-cta">
                <a class="btn-hero-primary" href="booking.php">Réserver maintenant →</a>
                <a class="btn-hero-secondary" href="#chambres">Voir les chambres</a>
            </div>
        </div>
    </section>

    <!-- FEATURES BAR -->
    <div class="features-bar">
        <div class="feature-item">
            <div class="feature-icon">📶</div>
            <div class="feature-text">
                <div class="ft-title">Wifi Premium</div>
                <div class="ft-sub">Fibre optique gratuite</div>
            </div>
        </div>
        <div class="feature-item">
            <div class="feature-icon">🍳</div>
            <div class="feature-text">
                <div class="ft-title">Petit-déjeuner</div>
                <div class="ft-sub">Buffet inclus</div>
            </div>
        </div>
        <div class="feature-item">
            <div class="feature-icon">🅿️</div>
            <div class="feature-text">
                <div class="ft-title">Parking</div>
                <div class="ft-sub">Sécurisé & gratuit</div>
            </div>
        </div>
        <div class="feature-item">
            <div class="feature-icon">🛎️</div>
            <div class="feature-text">
                <div class="ft-title">Service Conciergerie</div>
                <div class="ft-sub">Disponible 24h/24</div>
            </div>
        </div>
        <div class="feature-item">
            <div class="feature-icon">❄️</div>
            <div class="feature-text">
                <div class="ft-title">Climatisation</div>
                <div class="ft-sub">Réglage individuel</div>
            </div>
        </div>
    </div>

    <!-- CHAMBRES -->
    <section class="rooms-section" id="chambres">
        <div class="container">
            <div class="section-header reveal">
                <div class="section-eyebrow">🏆 Nos hébergements de prestige</div>
                <h2 class="section-title">Chambres & Suites</h2>
                <p class="section-sub"><?= $chambres_dispo ?> chambres disponibles - Réservez votre séjour de rêve</p>
            </div>
            
            <div class="rooms-filter reveal">
                <button class="filter-btn active" onclick="filterRooms('all', this)">✨ Toutes (<?= $chambres_dispo ?>)</button>
                <?php if (!empty($types)): ?>
                    <?php foreach($types as $type): ?>
                        <button class="filter-btn" onclick="filterRooms('<?= strtolower(htmlspecialchars($type['type_chambre'])) ?>', this)">
                            🏠 <?= htmlspecialchars($type['type_chambre']) ?> (<?= (int)$type['count'] ?>)
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="rooms-grid" id="rooms-grid">
                <?php
                $stmt_rooms = $pdo->query("SELECT * FROM rooms WHERE statut = 'disponible' ORDER BY prix_par_nuit ASC LIMIT 12");
                while($room = $stmt_rooms->fetch(PDO::FETCH_ASSOC)):
                ?>
                <div class="room-card reveal" data-type="<?= strtolower(htmlspecialchars($room['type_chambre'])) ?>">
                    
<div class="room-thumb"
     style="
        background-image:url('uploads/chambres/<?= htmlspecialchars($room['image']) ?>');
        background-size:cover;
        background-position:center;
     ">

    <?php if($room['statut'] == 'disponible'): ?>
        <span class="room-badge badge-avail">✓ Disponible</span>
    <?php endif; ?>

</div>

                    <div class="room-body">
                        <div class="room-type">⭐ <?= htmlspecialchars($room['type_chambre']) ?></div>
                        <div class="room-name">Chambre <?= htmlspecialchars($room['numero_chambre']) ?></div>
                        <div class="room-feats">
                            <span class="room-feat"><i class="fas fa-wifi"></i> WiFi Premium</span>
                            <span class="room-feat"><i class="fas fa-users"></i> <?= (int)$room['capacite'] ?> pers.</span>
                            <span class="room-feat"><i class="fas fa-tv"></i> Smart TV</span>
                        </div>
                        <?php if($room['description']): ?>
                            <div class="room-feats">
                                <span class="room-feat"><i class="fas fa-info-circle"></i> <?= htmlspecialchars(substr($room['description'],0,35)) ?>...</span>
                            </div>
                        <?php endif; ?>
                        <div class="room-footer">
                            <div class="room-price">
                                <span class="price-num"><?= number_format($room['prix_par_nuit'],0) ?></span>
                                <span class="price-unit">DA / nuit</span>
                            </div>
                            <a href="booking.php?room_id=<?= (int)$room['id'] ?>" class="btn-book">
                                <i class="fas fa-calendar-check"></i> Réserver
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- SERVICES -->
    <section class="about-section" id="services">
        <div class="container">
            <div class="about-grid">
                <div class="about-text reveal">
                    <div class="section-eyebrow">🌟 L'excellence à la française</div>
                    <h2 class="section-title">Un art de vivre unique</h2>
                    <p>Situé au cœur de Béjaia, Hôtel Étoile réinvente l'hospitalité avec élégance et modernité. Notre établissement 5 étoiles propose actuellement <strong><?php echo $chambres_dispo; ?> chambres disponibles</strong> pour votre plus grand confort.</p>
                    <p>✓ Réservation en ligne sécurisée<br>
                    ✓ Paiement à l'arrivée sans frais<br>
                    ✓ Annulation gratuite jusqu'à 48h avant<br>
                    ✓ Petit-déjeuner buffet inclus</p>
                    <div style="margin-top: 2rem;">
                        <a href="booking.php" class="btn-hero-primary" style="padding: 0.8rem 1.5rem;">Réserver maintenant →</a>
                    </div>
                </div>
                <div class="about-visual reveal">
                    <div class="about-main-img"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta-band text-center" id="contact">
        <div class="container">
            <h2>✨ Prêt à vivre l'expérience Hôtel Étoile ? ✨</h2>
            <p>Créez votre compte et profitez de -15% sur votre première réservation en ligne.</p>
            <div class="hero-cta" style="justify-content: center;">
                <?php if(!isset($_SESSION['user_id'])): ?>
                    <a class="btn-hero-primary" href="register.php">🎁 Créer un compte</a>
                    <a class="btn-hero-secondary" href="login.php">🔑 Se connecter</a>
                <?php else: ?>
                    <a class="btn-hero-primary" href="booking.php">📅 Nouvelle réservation</a>
                    <a class="btn-hero-secondary" href="profile.php">📋 Mes réservations</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <span class="logo-text">🏨 Hôtel Étoile</span>
                    <p style="margin-top: 1rem;">Réservation en ligne sécurisée • Paiement à l'arrivée • Service 24h/24</p>
                    <div style="margin-top: 1rem;">
                        <i class="fab fa-facebook" style="margin-right: 1rem; cursor: pointer;"></i>
                        <i class="fab fa-instagram" style="margin-right: 1rem; cursor: pointer;"></i>
                        <i class="fab fa-twitter" style="cursor: pointer;"></i>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>Navigation</h4>
                    <a href="index.php">🏠 Accueil</a>
                    <a href="#chambres">🛏️ Chambres</a>
                    <a href="booking.php">📅 Réserver</a>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="profile.php">👤 Mon profil</a>
                    <?php endif; ?>
                </div>
                <div class="footer-col">
                    <h4>Mon compte</h4>
                    <?php if(!isset($_SESSION['user_id'])): ?>
                        <a href="login.php">🔐 Connexion</a>
                        <a href="register.php">📝 Inscription</a>
                    <?php else: ?>
                        <a href="profile.php">📋 Mes réservations</a>
                        <a href="logout.php">🚪 Déconnexion</a>
                    <?php endif; ?>
                </div>
                <div class="footer-col">
                    <h4>Contact</h4>
                    <div class="contact-item"><i class="fas fa-map-marker-alt"></i> Béjaïa, Algérie</div>
                    <div class="contact-item"><i class="fas fa-phone"></i> +213 36 67 45 67</div>
                    <div class="contact-item"><i class="fas fa-envelope"></i> hotel@hotel-etoile.dz</div>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© 2026 Hôtel Étoile — Tous droits réservés</span>
            </div>
        </div>
    </footer>

    <script>
        // Navbar scroll
        window.addEventListener('scroll', () => {
            const navbar = document.getElementById('navbar');
            if (navbar) {
                navbar.classList.toggle('scrolled', window.scrollY > 50);
            }
        });

        // Scroll reveal
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if(entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        // Filter chambres
        function filterRooms(type, btn) {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.room-card').forEach(card => {
                if (type === 'all' || card.dataset.type === type) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Mobile menu
        function toggleMenu() {
            const links = document.querySelector('.nav-links');
            if (links) {
                links.classList.toggle('mobile-open');
            }
        }
    </script>
</body>
</html>