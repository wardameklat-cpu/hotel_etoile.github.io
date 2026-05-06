<?php
require_once 'database.php';

$rooms = $pdo->query("SELECT * FROM rooms ORDER BY prix_par_nuit ASC")->fetchAll(PDO::FETCH_ASSOC);

// ✅ Fix : définir $types avant usage
$types  = ['Simple', 'Double', 'Deluxe', 'Suite'];
$emojis = ['Simple'=>'🛏','Double'=>'🛏','Deluxe'=>'🛏','Suite'=>'👑'];

// ✅ Chemin absolu vers les images (fix affichage photos)

$upload_path = '/blachbox/uploads/chambres/';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Chambres — Hôtel Étoile</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="rooms.css"/>
</head>
<body>

<!-- NAV -->
<nav>
    <a class="nav-brand" href="index.php">
        <div class="nav-logo">🏨</div>
        <span class="nav-brand-name">Hôtel Étoile</span>
    </a>
    <div class="nav-actions">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a class="notif-btn" href="notifications.php" title="Notifications">
                🔔
                <?php
                $nb = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=:uid AND lu=0");
                $nb->execute([':uid' => $_SESSION['user_id']]);
                if ($nb->fetchColumn() > 0): ?>
                    <div class="notif-dot"></div>
                <?php endif; ?>
            </a>
            <span class="btn-user">👤 <?= htmlspecialchars($_SESSION['prenom'] ?? $_SESSION['nom'] ?? 'Client') ?></span>
            <a class="btn-gold-nav" href="logout.php">Déconnexion</a>
        <?php else: ?>
            <a class="btn-user" href="login.php">Se connecter</a>
            <a class="btn-gold-nav" href="register.php">S'inscrire</a>
        <?php endif; ?>
    </div>
</nav>

<!-- FILTER BAR -->
<div class="filter-bar">
    <button class="filter-chip active" onclick="filterCards('all',this)">Toutes</button>
    <?php foreach ($types as $t): ?>
        <button class="filter-chip" onclick="filterCards('<?= $t ?>',this)"><?= $t ?></button>
    <?php endforeach; ?>
    <button class="filter-chip" onclick="filterCards('disponible',this)">✅ Disponibles</button>
    <span class="filter-count" id="filter-count">
        <?= count($rooms) ?> chambre<?= count($rooms) > 1 ? 's' : '' ?>
    </span>
</div>

<!-- MAIN -->
<div class="main">

<?php foreach ($rooms as $room):
$img_url = !empty($room['image']) ? $upload_path . $room['image'] : '';
    $dispo   = $room['statut'] === 'disponible';
    $type_l  = strtolower($room['type_chambre']);
    $emoji   = $emojis[$room['type_chambre']] ?? '🛏';
    $ph_class = 'placeholder-bg-' . $type_l;

    $rb_class = $dispo ? 'rb-dispo' : ($room['statut'] === 'reserve' ? 'rb-reserve' : 'rb-maintenance');
    $rb_label = $dispo ? '✅ Disponible' : ($room['statut'] === 'reserve' ? '⏳ Réservée' : '🔧 Maintenance');

    $feats_map = [
        'Simple'  => [['📶','Wifi gratuit'],['🚿','Douche privée'],['📺','TV écran plat'],['❄️','Climatisation']],
        'Double'  => [['📶','Wifi gratuit'],['🚿','Douche & baignoire'],['📺','TV écran plat'],['❄️','Climatisation'],['☕','Cafetière'],['🔒','Coffre-fort']],
        'Deluxe'  => [['📶','Wifi fibre'],['🛁','Baignoire îlot'],['📺','Smart TV 55"'],['❄️','Clim. silencieuse'],['☕','Machine Nespresso'],['🔒','Coffre-fort'],['🍷','Minibar'],['👔','Service pressing']],
        'Suite'   => [['📶','Wifi fibre dédiée'],['🛁','Jacuzzi'],['📺','Home cinéma 75"'],['❄️','Clim. 4 zones'],['🍳','Pdj + dîner inclus'],['🎭','Butler personnel'],['🥂','Bouteille offerte'],['🌇','Terrasse privée']],
    ];
    $feats = $feats_map[$room['type_chambre']] ?? [['📶','Wifi'],['🚿','Salle de bain']];

    // ✅ URL absolue de l'image
    $img_url = $room['image'] ? $upload_path . $room['image'] : '';

    $modal_data = json_encode([
        'id'          => $room['id'],
        'nom'         => $room['type_chambre'] . ' N°' . $room['numero_chambre'],
        'type'        => $room['type_chambre'],
        'numero'      => $room['numero_chambre'],
        'prix'        => $room['prix_par_nuit'],
        'capacite'    => $room['capacite'],
        'description' => $room['description'] ?? '',
        'statut'      => $room['statut'],
        'image'       => $img_url,  // ✅ URL absolue
        'dispo'       => $dispo,
        'feats'       => $feats,
        'rb_label'    => $rb_label,
        'ph_class'    => $ph_class,
        'emoji'       => $emoji,
    ]);
?>
<div class="room-card reveal"
     data-type="<?= htmlspecialchars($room['type_chambre']) ?>"
     data-avail="<?= $dispo ? 'true' : 'false' ?>">

    <!-- IMAGE -->
  <div class="room-img-wrap">
    <?php if (!empty($img_url)): ?>
        <img src="<?= $img_url ?>" alt="chambre">
    <?php else: ?>
        <div class="room-placeholder <?= $ph_class ?>">
            <?= $emoji ?>
        </div>
    <?php endif; ?>
</div>

    <!-- BODY -->
    <div class="card-body">
        <div class="card-top">
            <div>
                <div class="room-name"><?= htmlspecialchars($room['type_chambre']) ?> N°<?= htmlspecialchars($room['numero_chambre']) ?></div>
                <div class="room-num">👥 <?= $room['capacite'] ?> personne<?= $room['capacite'] > 1 ? 's' : '' ?></div>
            </div>
        </div>

        <div class="features">
            <?php foreach (array_slice($feats, 0, 4) as $f): ?>
                <div class="feat-row">
                    <span class="feat-icon"><?= $f[0] ?></span> <?= htmlspecialchars($f[1]) ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($room['description']): ?>
            <div class="room-desc"><?= htmlspecialchars($room['description']) ?></div>
        <?php endif; ?>

        <div class="card-footer">
            <div>
                <div class="price-new"><?= number_format($room['prix_par_nuit'], 0) ?> <span>DA / nuit</span></div>
                <div class="price-sub">taxes et frais compris</div>
            </div>
            <div style="text-align:right;display:flex;flex-direction:column;gap:6px;align-items:flex-end;">
                <div style="display:flex;gap:8px;">
                    <button class="btn-details" onclick='openModal(<?= $modal_data ?>)'>🔍 Détails</button>
                    <?php if ($dispo): ?>
                        <a class="btn-reserver" href="booking.php?room_id=<?= $room['id'] ?>">Réserver</a>
                    <?php else: ?>
                        <button class="btn-reserver disabled" disabled>Indisponible</button>
                    <?php endif; ?>
                </div>
                <div class="price-note">Le montant ne sera pas encore facturé</div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php if (empty($rooms)): ?>
<div style="text-align:center;padding:60px 20px;background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--border);">
    <div style="font-size:48px;margin-bottom:16px;">🛏</div>
    <h3 style="font-family:'Cormorant Garamond',serif;color:var(--blue);margin-bottom:8px;">Aucune chambre disponible</h3>
    <p style="color:var(--text-muted);">Revenez bientôt pour découvrir nos chambres.</p>
</div>
<?php endif; ?>

</div><!-- /main -->

<!-- ═══════════════════ MODAL DÉTAILS ═══════════════════ -->
<div class="modal-overlay" id="modal-overlay" onclick="closeModalOutside(event)">
    <div class="modal" id="modal">

        <div class="modal-img" id="modal-img-wrap">
            <button class="modal-close" onclick="closeModal()">✕</button>
            <img id="modal-img" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover;"/>
            <div class="modal-img-placeholder" id="modal-placeholder"></div>
        </div>

        <div class="modal-body">
            <div class="modal-header">
                <div>
                    <div class="modal-title" id="modal-title">—</div>
                    <div class="modal-sub" id="modal-sub">—</div>
                </div>
                <div>
                    <div class="modal-price" id="modal-price">—</div>
                    <small style="font-size:11px;color:var(--text-muted);font-family:'DM Sans',sans-serif;display:block;text-align:right;">par nuit</small>
                </div>
            </div>

            <!-- INFO GRID -->
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Type</div><div class="info-val" id="modal-type">—</div></div>
                <div class="info-item"><div class="info-label">Capacité</div><div class="info-val" id="modal-cap">—</div></div>
                <div class="info-item"><div class="info-label">Numéro</div><div class="info-val" id="modal-num">—</div></div>
                <div class="info-item"><div class="info-label">Statut</div><div class="info-val" id="modal-statut">—</div></div>
            </div>

            <!-- DESCRIPTION -->
            <div class="modal-section" id="modal-desc-section">
                <div class="modal-section-title">Description</div>
                <div class="modal-desc" id="modal-desc">—</div>
            </div>

            <!-- ÉQUIPEMENTS -->
            <div class="modal-section">
                <div class="modal-section-title">Équipements inclus</div>
                <div class="feats-grid" id="modal-feats"></div>
            </div>

            <!-- ACTIONS -->
            <div class="modal-footer">
                <a class="btn-book-modal" id="modal-book-btn" href="#">Réserver cette chambre →</a>
                <button class="btn-close-modal" onclick="closeModal()">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
// FILTER
function filterCards(type, btn) {
    document.querySelectorAll('.filter-chip').forEach(b => {
        b.classList.remove('active');
    });

    btn.classList.add('active');

    let count = 0;

    document.querySelectorAll('.room-card').forEach(card => {

        const roomType = card.dataset.type.toLowerCase();

        let show = false;

        if(type === 'all'){

            show = true;

        } else if(type === 'disponible'){

            show = card.dataset.avail === 'true';

        } else {

            show = roomType === type.toLowerCase();
        }

        card.style.display = show ? 'grid' : 'none';

        if(show) count++;
    });

    document.getElementById('filter-count').textContent =
        count + ' chambre' + (count > 1 ? 's' : '');
}



// REVEAL
const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
}, {threshold: 0.07});
document.querySelectorAll('.reveal').forEach(el => obs.observe(el));

// MODAL
function openModal(data) {
    const imgEl = document.getElementById('modal-img');
    const phEl  = document.getElementById('modal-placeholder');

    if (data.image) {
        imgEl.src = data.image;  // ✅ URL absolue directement
        imgEl.style.display = 'block';
        phEl.style.display  = 'none';
        imgEl.onerror = function() {
            // Si l'image échoue, afficher le placeholder emoji
            this.style.display = 'none';
            phEl.textContent   = data.emoji;
            phEl.className     = 'modal-img-placeholder ' + data.ph_class;
            phEl.style.display = 'flex';
        };
    } else {
        imgEl.style.display = 'none';
        phEl.textContent    = data.emoji;
        phEl.className      = 'modal-img-placeholder ' + data.ph_class;
        phEl.style.display  = 'flex';
    }

    document.getElementById('modal-title').textContent  = data.nom;
    document.getElementById('modal-sub').textContent    = data.type + ' · ' + data.rb_label;
    document.getElementById('modal-price').textContent  = Number(data.prix).toLocaleString('fr-FR') + ' DA';
    document.getElementById('modal-type').textContent   = data.type;
    document.getElementById('modal-cap').textContent    = data.capacite + ' personne' + (data.capacite > 1 ? 's' : '');
    document.getElementById('modal-num').textContent    = 'N°' + data.numero;
    document.getElementById('modal-statut').textContent = data.rb_label;

    const descSec = document.getElementById('modal-desc-section');
    if (data.description) {
        document.getElementById('modal-desc').textContent = data.description;
        descSec.style.display = 'block';
    } else {
        descSec.style.display = 'none';
    }

    document.getElementById('modal-feats').innerHTML = data.feats.map(f =>
        `<div class="feat-item"><span class="feat-item-icon">${f[0]}</span>${f[1]}</div>`
    ).join('');

    const bookBtn = document.getElementById('modal-book-btn');
    if (data.dispo) {
        bookBtn.href = 'booking.php?room_id=' + data.id;
        bookBtn.className = 'btn-book-modal';
        bookBtn.textContent = 'Réserver cette chambre →';
    } else {
        bookBtn.removeAttribute('href');
        bookBtn.className = 'btn-book-modal disabled';
        bookBtn.textContent = 'Chambre indisponible';
    }

    document.getElementById('modal-overlay').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('modal-overlay').classList.remove('open');
    document.body.style.overflow = '';
    // Reset image pour éviter le flash
    document.getElementById('modal-img').src = '';
}

function closeModalOutside(e) {
    if (e.target === document.getElementById('modal-overlay')) closeModal();
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>
</body>
</html>