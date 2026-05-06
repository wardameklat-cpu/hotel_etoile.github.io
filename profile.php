<?php
session_start();
require_once 'database.php';

// Rediriger si non connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$nom     = $_SESSION['nom'] ?? 'Utilisateur';
$email   = $_SESSION['hotel_user']['email'] ?? '';

// Initiales pour l'avatar
$parts    = explode(' ', $nom);
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));

// ============================================================
// ANNULATION via POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $cancel_id = (int)$_POST['cancel_id'];
    $user_email = $_SESSION['hotel_user']['email'] ?? '';
$pdo->prepare("UPDATE bookings SET statut='annulee' WHERE id=:id AND (user_id=:uid OR email=:email)")
    ->execute([':id' => $cancel_id, ':uid' => $user_id, ':email' => $user_email]);
    header('Location: profile.php');
    exit;
}

// ============================================================
// RÉCUPÉRER LES RÉSERVATIONS
// ============================================================
$user_email = $_SESSION['hotel_user']['email'] ?? '';

$stmt = $pdo->prepare("
    SELECT b.*, r.numero_chambre, r.type_chambre, r.prix_par_nuit, r.description
    FROM bookings b
    LEFT JOIN rooms r ON b.room_id = r.id
    WHERE b.user_id = :uid OR b.email = :email
    ORDER BY b.created_at DESC
");
$stmt->execute([':uid' => $user_id, ':email' => $user_email]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STATS
$total      = count($bookings);
$confirmees = count(array_filter($bookings, fn($b) => $b['statut'] === 'confirmee'));
$terminees  = count(array_filter($bookings, fn($b) => $b['statut'] === 'terminee'));
$annulees   = count(array_filter($bookings, fn($b) => $b['statut'] === 'annulee'));
$total_da   = array_sum(array_column(array_filter($bookings, fn($b) => $b['statut'] !== 'annulee'), 'montant_total'));
$total_nuits= array_sum(array_column($bookings, 'nb_nuits'));

// Thèmes visuels
$thumbs = ['rt1','rt2','rt3','rt4'];

// Badge statut
function statusBadge($statut) {
    return match($statut) {
        'confirmee'  => ['class' => 'sb-confirmed', 'label' => '✅ Confirmée'],
        'en_attente' => ['class' => 'sb-pending',   'label' => '⏳ En attente'],
        'annulee'    => ['class' => 'sb-cancelled', 'label' => '❌ Annulée'],
        'terminee'   => ['class' => 'sb-completed', 'label' => '🏁 Terminée'],
        default      => ['class' => 'sb-pending',   'label' => ucfirst($statut)],
    };
}

function fmtDate($d) {
    if (!$d) return '—';
    return date('d M Y', strtotime($d));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hôtel Étoile — Historique des réservations</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="profile.css" />
</head>
<body>

<!-- NAVBAR -->
<nav>
    <div class="nav-left">
        <a class="nav-brand" href="index.php">
            <div class="logo-icon">🏨</div>
            <span class="logo-text">Hôtel Étoile</span>
        </a>
    </div>
    <div class="nav-right">
        <div class="nav-page-title">Historique des réservations</div>
        <div class="nav-user">
            <div>
                <div class="user-name"><?= htmlspecialchars($nom) ?></div>
                <div class="user-role">Client membre</div>
            </div>
            <div class="user-avatar"><?= $initials ?></div>
        </div>
    </div>
</nav>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-section-label">Menu principal</div>
    <a class="sidebar-link" href="index.php"><div class="sl-icon">🏠</div> Accueil</a>
    <a class="sidebar-link" href="rooms.php"><div class="sl-icon">🛏</div> Chambres disponibles</a>
    <a class="sidebar-link" href="booking.php"><div class="sl-icon">➕</div> Nouvelle réservation<span class="sl-badge">Nouveau</span></a>



    <div class="sidebar-section-label">Support</div>
    <a class="sidebar-link" href="index.php#contact"><div class="sl-icon">💬</div> Contact hôtel</a>

    <div class="sidebar-bottom">
        <div class="sidebar-profile">
            <div class="sp-avatar"><?= $initials ?></div>
            <div>
                <div class="sp-name"><?= htmlspecialchars($nom) ?></div>
                <div class="sp-email"><?= htmlspecialchars($email) ?></div>
            </div>
            <a class="sp-logout" href="logout.php" title="Se déconnecter">🚪</a>
        </div>
    </div>
</div>

<!-- MAIN -->
<div class="main">
<div class="content">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="page-header-left">
            <h1>Mes réservations</h1>
            <p>Consultez et gérez l'ensemble de vos séjours à l'Hôtel Étoile</p>
        </div>
        <a class="btn-new" href="booking.php">+ Nouvelle réservation</a>
    </div>

    <!-- STATS -->
    <div class="stats-strip">
        <div class="stat-card">
            <div class="stat-icon si-blue">📋</div>
            <div class="stat-info">
                <div class="stat-num"><?= $total ?></div>
                <div class="stat-label">Total réservations</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-green">✅</div>
            <div class="stat-info">
                <div class="stat-num"><?= $confirmees ?></div>
                <div class="stat-label">Confirmées</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-gold">💰</div>
            <div class="stat-info">
                <div class="stat-num"><?= number_format($total_da, 0) ?></div>
                <div class="stat-label">DA dépensés</div>
            </div>
        </div>
       
    </div>

    <!-- FILTERS -->
    <div class="filters-bar">
        <div class="filter-group">
            <span class="filter-label">🔍</span>
            <input class="filter-input" type="text" placeholder="Rechercher une réservation..." oninput="filterAll()" id="search-input" />
        </div>
        <div class="filter-sep"></div>
        <div class="filter-status-btns" id="status-btns">
            <button class="fstatus-btn active" onclick="setStatus('all',this)">Tous</button>
            <button class="fstatus-btn fs-confirmed" onclick="setStatus('confirmee',this)">✅ Confirmées</button>
            <button class="fstatus-btn fs-pending" onclick="setStatus('en_attente',this)">⏳ En attente</button>
            <button class="fstatus-btn fs-completed" onclick="setStatus('terminee',this)">🏁 Terminées</button>
            <button class="fstatus-btn fs-cancelled" onclick="setStatus('annulee',this)">❌ Annulées</button>
        </div>
        <button class="btn-reset" onclick="resetFilters()">↺ Réinitialiser</button>
    </div>

    <!-- RESERVATIONS LIST -->
    <div class="reservations-list" id="resa-list">

    <?php if(empty($bookings)): ?>
        <div class="empty-state show">
            <div class="empty-icon">📭</div>
            <h3>Aucune réservation</h3>
            <p>Vous n'avez pas encore effectué de réservation à l'Hôtel Étoile.</p>
            <a class="btn-new" href="booking.php" style="display:inline-flex;margin:0 auto;">Réserver une chambre</a>
        </div>
    <?php else: ?>

    <?php foreach($bookings as $i => $b):
        $badge  = statusBadge($b['statut']);
        $thumb  = $thumbs[$i % 4];
        $emoji  = in_array($b['type_chambre'], ['Suite']) ? '👑' : '🛏';
        $chambre_nom = ($b['type_chambre'] ?? 'Chambre') . ' N°' . ($b['numero_chambre'] ?? '—');
        $pn     = $b['prix_par_nuit'] ?? 0;
        $nuits  = $b['nb_nuits'] ?? 0;
        $total_b= $b['montant_total'] ?? 0;
        $year   = date('Y', strtotime($b['created_at'] ?? 'now'));
        $searchStr = strtolower($chambre_nom . ' ' . ($b['prenom']??'') . ' ' . ($b['nom']??'') . ' ' . ($b['reference']??''));
    ?>
    <div class="resa-card"
         data-status="<?= $b['statut'] ?>"
         data-year="<?= $year ?>"
         data-search="<?= htmlspecialchars($searchStr) ?>">

        <div class="resa-main" onclick="toggleCard(this.parentElement)">
            <div class="resa-thumb <?= $thumb ?>"><?= $emoji ?></div>
            <div class="resa-info">
                <div class="ri-id">#<?= htmlspecialchars($b['reference'] ?? 'RES-' . $b['id']) ?></div>
                <div class="ri-name"><?= htmlspecialchars($chambre_nom) ?></div>
                <div class="ri-dates">
                    <span><?= fmtDate($b['date_arrivee']) ?></span>
                    <span>→</span>
                    <span><?= fmtDate($b['date_depart']) ?></span>
                    <span class="rd-nights"><?= $nuits ?> nuit<?= $nuits > 1 ? 's' : '' ?></span>
                </div>
            </div>
            <div class="resa-guests">
                <div class="rg-count"><?= $b['nb_personnes'] ?? 1 ?></div>
                <div class="rg-label">personne<?= ($b['nb_personnes'] ?? 1) > 1 ? 's' : '' ?></div>
            </div>
            <div class="resa-price">
                <div class="rp-amount"><?= number_format($total_b, 0) ?> DA</div>
                <div class="rp-unit">total</div>
                <?php if($pn > 0): ?>
                <div class="rp-per-night"><?= number_format($pn, 0) ?> DA / nuit</div>
                <?php endif; ?>
            </div>
            <div class="resa-actions">
                <span class="status-badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                <div class="resa-action-btns">
                    <?php if($b['statut'] === 'confirmee' || $b['statut'] === 'en_attente'): ?>
                      <button class="btn-sm btn-sm-blue" onclick="event.stopPropagation(); toggleCard(this.closest('.resa-card'))">Détails</button>
                        <button class="btn-sm btn-sm-red" onclick="event.stopPropagation(); openCancel(<?= $b['id'] ?>, '<?= htmlspecialchars($b['reference'] ?? 'RES-'.$b['id']) ?>')">Annuler</button>
                    <?php elseif($b['statut'] === 'terminee'): ?>
                        <button class="btn-sm btn-sm-blue" onclick="event.stopPropagation()">Revoir</button>
                        <a class="btn-sm btn-sm-gold" href="booking.php?room_id=<?= $b['room_id'] ?>" onclick="event.stopPropagation()">🔄 Réserver</a>
                    <?php else: ?>
                        <button class="btn-sm btn-sm-outline" onclick="event.stopPropagation(); toggleCard(this.closest('.resa-card'))">Voir</button>
                        <a class="btn-sm btn-sm-gold" href="booking.php?room_id=<?= $b['room_id'] ?>" onclick="event.stopPropagation()">🔄 Re-réserver</a>
                    <?php endif; ?>
                    <span class="expand-icon">▾</span>
                </div>
            </div>
        </div>

        <!-- DETAIL PANEL -->
        <div class="resa-detail">
            <div class="detail-grid">
                <div class="detail-section">
                    <h4>📋 Informations chambre</h4>
                    <div class="detail-row"><span class="dr-label">Chambre</span><span class="dr-value blue"><?= htmlspecialchars($chambre_nom) ?></span></div>
                    <div class="detail-row"><span class="dr-label">Type</span><span class="dr-value"><?= htmlspecialchars($b['type_chambre'] ?? '—') ?></span></div>
                    <div class="detail-row"><span class="dr-label">Capacité</span><span class="dr-value"><?= $b['nb_personnes'] ?? 1 ?> personne(s)</span></div>
                    <div style="margin-top:10px;">
                        <div class="dr-label" style="margin-bottom:6px;">Services</div>
                        <div class="services-tags">
                            <span class="srv-tag">📶 Wifi</span>
                            <?php if($b['option_dejeuner']): ?><span class="srv-tag">☕ Petit-déj.</span><?php endif; ?>
                            <?php if($b['option_clim']): ?><span class="srv-tag">❄️ Clim</span><?php endif; ?>
                            <?php if($b['option_parking']): ?><span class="srv-tag">🅿️ Parking</span><?php endif; ?>
                            <?php if($b['option_navette']): ?><span class="srv-tag">🚌 Navette</span><?php endif; ?>
                        </div>
                    </div>
                    <?php if($b['demandes_speciales']): ?>
                    <div style="margin-top:10px;">
                        <div class="dr-label" style="margin-bottom:4px;">Demandes spéciales</div>
                        <div style="font-size:12px;color:var(--text-mid);font-style:italic;"><?= htmlspecialchars($b['demandes_speciales']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="detail-section">
                    <h4>💰 Détails du paiement</h4>
                    <div class="detail-row"><span class="dr-label">Prix / nuit</span><span class="dr-value"><?= number_format($pn, 0) ?> DA</span></div>
                    <div class="detail-row"><span class="dr-label">Nombre de nuits</span><span class="dr-value"><?= $nuits ?> nuit<?= $nuits > 1 ? 's' : '' ?></span></div>
                    <div class="detail-row"><span class="dr-label">Arrivée</span><span class="dr-value"><?= fmtDate($b['date_arrivee']) ?></span></div>
                    <div class="detail-row"><span class="dr-label">Départ</span><span class="dr-value"><?= fmtDate($b['date_depart']) ?></span></div>
                    <div class="detail-row" style="border-top:1px solid var(--border);padding-top:8px;margin-top:4px;">
                        <span class="dr-label" style="font-weight:600;color:var(--text);">Total</span>
                        <span class="dr-value gold" style="font-size:1.1rem;"><?= number_format($total_b, 0) ?> DA</span>
                    </div>
                    <div class="detail-row">
                        <span class="dr-label">Mode de paiement</span>
                        <span class="dr-value"><?= $b['mode_paiement'] === 'hotel' ? 'À la réception' : 'En ligne' ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="dr-label">Heure d'arrivée</span>
                        <span class="dr-value"><?= htmlspecialchars($b['heure_arrivee'] ?? 'Flexible') ?></span>
                    </div>
                </div>

                <div class="detail-section">
                    <h4>👤 Informations client</h4>
                    <div class="detail-row"><span class="dr-label">Nom complet</span><span class="dr-value"><?= htmlspecialchars(($b['prenom']??'') . ' ' . ($b['nom']??'')) ?></span></div>
                    <div class="detail-row"><span class="dr-label">Email</span><span class="dr-value" style="font-size:12px;"><?= htmlspecialchars($b['email'] ?? '—') ?></span></div>
                    <div class="detail-row"><span class="dr-label">Téléphone</span><span class="dr-value"><?= htmlspecialchars($b['telephone'] ?? '—') ?></span></div>
                    <div class="detail-row"><span class="dr-label">Nationalité</span><span class="dr-value"><?= htmlspecialchars($b['nationalite'] ?? '—') ?></span></div>
                    <div class="detail-row"><span class="dr-label">Référence</span><span class="dr-value" style="font-family:monospace;"><?= htmlspecialchars($b['reference'] ?? '—') ?></span></div>
                    <div class="detail-row"><span class="dr-label">Réservé le</span><span class="dr-value"><?= fmtDate($b['created_at']) ?></span></div>
                </div>
            </div>

            <div class="detail-actions">
                <?php if($b['statut'] === 'confirmee' || $b['statut'] === 'en_attente'): ?>
                    <button class="btn-detail bd-red" onclick="openCancel(<?= $b['id'] ?>, '<?= htmlspecialchars($b['reference'] ?? 'RES-'.$b['id']) ?>')">❌ Annuler</button>
                <?php endif; ?>
                <?php if($b['statut'] === 'terminee' || $b['statut'] === 'annulee'): ?>
                    <a class="btn-detail bd-gold" href="booking.php?room_id=<?= $b['room_id'] ?>">🔄 Réserver à nouveau</a>
                <?php endif; ?>
                <a class="btn-detail bd-outline" href="index.php">🏠 Accueil</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>

    </div><!-- /reservations-list -->

    <!-- EMPTY STATE (filtre JS) -->
    <div class="empty-state" id="empty-state">
        <div class="empty-icon">📭</div>
        <h3>Aucune réservation trouvée</h3>
        <p>Aucune réservation ne correspond à vos critères.</p>
        <button class="btn-new" onclick="resetFilters()" style="display:inline-flex;margin:0 auto;">↺ Réinitialiser</button>
    </div>

    <!-- PAGINATION -->
    <div class="pagination">
        <div class="pagination-info" id="pag-info">Affichage de <?= $total ?> réservation<?= $total > 1 ? 's' : '' ?></div>
        <div class="pagination-btns">
            <button class="pg-btn" disabled>‹</button>
            <button class="pg-btn active">1</button>
            <button class="pg-btn" disabled>›</button>
        </div>
    </div>

</div>
</div>

<!-- CANCEL MODAL -->
<div class="modal-overlay" id="cancel-modal">
    <div class="modal">
        <div class="modal-icon">⚠️</div>
        <h3>Annuler la réservation ?</h3>
        <p>Vous êtes sur le point d'annuler la réservation <strong id="modal-resa-ref"></strong>. Cette action est irréversible.</p>
        <form method="POST" action="profile.php">
            <input type="hidden" name="cancel_id" id="cancel-id-input" />
            <div class="modal-btns">
                <button type="button" class="modal-cancel" onclick="closeCancel()">Garder ma réservation</button>
                <button type="submit" class="modal-confirm">Oui, annuler</button>
            </div>
        </form>
    </div>
</div>

<script>
let activeStatus = 'all';

function toggleCard(card) {
    card.classList.toggle('expanded');
}

function setStatus(status, btn) {
    activeStatus = status;
    document.querySelectorAll('.fstatus-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterAll();
}

function filterAll() {
    const search = document.getElementById('search-input').value.toLowerCase();
    const cards = document.querySelectorAll('.resa-card');
    let visible = 0;
    cards.forEach(card => {
        const matchStatus = activeStatus === 'all' || card.dataset.status === activeStatus;
        const matchSearch = !search || card.dataset.search.includes(search);
        const show = matchStatus && matchSearch;
        card.style.display = show ? 'block' : 'none';
        if(show) visible++;
    });
    document.getElementById('empty-state').classList.toggle('show', visible === 0 && document.querySelectorAll('.resa-card').length > 0);
    document.getElementById('pag-info').textContent = `Affichage de ${visible} réservation${visible !== 1 ? 's' : ''}`;
}

function resetFilters() {
    document.getElementById('search-input').value = '';
    activeStatus = 'all';
    document.querySelectorAll('.fstatus-btn').forEach(b => b.classList.remove('active'));
    document.querySelector('.fstatus-btn').classList.add('active');
    filterAll();
}

function openCancel(id, ref) {
    document.getElementById('cancel-id-input').value = id;
    document.getElementById('modal-resa-ref').textContent = '#' + ref;
    document.getElementById('cancel-modal').classList.add('open');
}

function closeCancel() {
    document.getElementById('cancel-modal').classList.remove('open');
}

document.getElementById('cancel-modal').addEventListener('click', function(e) {
    if(e.target === this) closeCancel();
});
</script>
</body>
</html>