<?php

require_once 'database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {

    $booking_id = (int)$_POST['booking_id'];

    // confirmer réservation
    $pdo->prepare("
        UPDATE bookings
        SET statut='confirmee'
        WHERE id=:id
    ")->execute([
        ':id' => $booking_id
    ]);

    // récupérer room_id
    $stmt = $pdo->prepare("
        SELECT room_id
        FROM bookings
        WHERE id=:id
    ");

    $stmt->execute([
        ':id' => $booking_id
    ]);

    $room_id = $stmt->fetchColumn();

    // IMPORTANT 🔥
    // chambre devient réservée
    $pdo->prepare("
        UPDATE rooms
        SET statut='reserve'
        WHERE id=:id
    ")->execute([
        ':id' => $room_id
    ]);

    header("Location: dashboard.php");
    exit;
}
// ============================================================
// CONFIRMER / REFUSER RESERVATION
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {

    $id = (int)$_POST['booking_id'];
    $action = $_POST['action'] ?? '';

    if ($action === 'confirmer') {

        // confirmer réservation
        $pdo->prepare("UPDATE bookings SET statut='confirmee' WHERE id=:id")
            ->execute([':id'=>$id]);

        // récupérer room_id
        $r = $pdo->prepare("SELECT room_id FROM bookings WHERE id=:id");
        $r->execute([':id'=>$id]);
        $room_id = $r->fetchColumn();

        // réserver la chambre
        if ($room_id) {
            $pdo->prepare("UPDATE rooms SET statut='reserve' WHERE id=:id")
                ->execute([':id'=>$room_id]);
        }
    }

    if ($action === 'refuser') {
        $pdo->prepare("UPDATE bookings SET statut='annulee' WHERE id=:id")
            ->execute([':id'=>$id]);
    }

    header("Location: dashboard.php");
    exit;
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php'); exit;
}

$nom      = $_SESSION['nom'] ?? 'Admin';
$parts    = explode(' ', $nom);
$initials = strtoupper(substr($parts[0],0,1).(isset($parts[1])?substr($parts[1],0,1):''));

$total_reservations = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$confirmees         = $pdo->query("SELECT COUNT(*) FROM bookings WHERE statut='confirmee'")->fetchColumn();
$total_revenus      = $pdo->query("SELECT COALESCE(SUM(montant_total),0) FROM bookings WHERE statut != 'annulee'")->fetchColumn();
$total_clients      = $pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$chambres_dispo     = $pdo->query("SELECT COUNT(*) FROM rooms WHERE statut='disponible'")->fetchColumn();
$chambres_total     = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$non_lues_admin     = $pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=0")->fetchColumn();

$last_bookings = $pdo->query("
    SELECT b.*, r.numero_chambre, r.type_chambre
    FROM bookings b LEFT JOIN rooms r ON b.room_id=r.id
    ORDER BY b.created_at DESC LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

$last_clients = $pdo->query("SELECT * FROM users WHERE role='client' ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$rooms_list   = $pdo->query("SELECT * FROM rooms ORDER BY numero_chambre")->fetchAll(PDO::FETCH_ASSOC);

function fmtDate($d){if(!$d)return'—';return date('d/m/Y',strtotime($d));}
function statusBadge($s){return match($s){'confirmee'=>['sb-confirmed','✅ Confirmée'],'en_attente'=>['sb-pending','⏳ En attente'],'annulee'=>['sb-cancelled','❌ Annulée'],'terminee'=>['sb-completed','🏁 Terminée'],default=>['sb-pending',ucfirst($s)]};}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Dashboard — Admin Hôtel Étoile</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="dashboard.css"/>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand"><a class="brand-logo" href="dashboard.php"><div class="brand-icon">🏨</div><div><div class="brand-name">Hôtel Étoile</div><div class="brand-sub">Administration</div></div></a></div>
    <nav class="sidebar-nav">
        <div class="nav-section">Principal</div>
        <a class="nav-link active" href="dashboard.php"><div class="ni">📊</div> Dashboard</a>
        <a class="nav-link" href="reservation.php"><div class="ni">📋</div> Réservations</a>
        <a class="nav-link" href="chambres.php"><div class="ni">🛏</div> Chambres</a>
        <a class="nav-link" href="clients.php"><div class="ni">👥</div> Clients</a>
        
    </nav>
    <div class="sidebar-bottom"><div class="admin-profile"><div class="ap-avatar"><?= $initials ?></div><div><div class="ap-name"><?= htmlspecialchars($nom) ?></div><div class="ap-role">Administrateur</div></div><a class="ap-logout" href="logout.php">🚪</a></div></div>
</div>
<div class="topbar">
    <div class="topbar-title">Dashboard — Vue d'ensemble</div>
    <div class="topbar-right">
        <span class="topbar-badge">🛏 <?= $chambres_dispo ?>/<?= $chambres_total ?> disponibles</span>
        <span style="font-size:13px;color:var(--text-muted);"><?= date('d/m/Y') ?></span>
    </div>
</div>
<div class="main"><div class="content">

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card animate a1"><div class="stat-icon si-blue">📋</div><div><div class="stat-num"><?= $total_reservations ?></div><div class="stat-label">Réservations</div><div class="stat-sub"><?= $confirmees ?> confirmées</div></div></div>
        <div class="stat-card animate a2"><div class="stat-icon si-gold">💰</div><div><div class="stat-num"><?= number_format($total_revenus,0) ?></div><div class="stat-label">DA revenus</div></div></div>
        <div class="stat-card animate a3"><div class="stat-icon si-green">👥</div><div><div class="stat-num"><?= $total_clients ?></div><div class="stat-label">Clients</div></div></div>
        <div class="stat-card animate a4"><div class="stat-icon si-purple">🛏</div><div><div class="stat-num"><?= $chambres_dispo ?>/<?= $chambres_total ?></div><div class="stat-label">Chambres dispo.</div></div></div>
    </div>

    <!-- QUICK ACTIONS -->
    <div class="quick-actions animate">
        <a class="qa-btn" href="chambres.php"><div class="qa-icon si-blue">🛏</div><div><div class="qa-text">Chambres</div><div class="qa-sub">Gérer & ajouter</div></div></a>
        <a class="qa-btn" href="reservation.php"><div class="qa-icon si-gold">📋</div><div><div class="qa-text">Réservations</div><div class="qa-sub"><?= $total_reservations ?> au total</div></div></a>
        <a class="qa-btn" href="clients.php"><div class="qa-icon si-green">👥</div><div><div class="qa-text">Clients</div><div class="qa-sub"><?= $total_clients ?> inscrits</div></div></a>
        <a class="qa-btn" href="notifications.php"><div class="qa-icon si-purple">🔔</div><div><div class="qa-text">Notifications</div><div class="qa-sub"><?= $non_lues_admin ?> non lues</div></div></a>
    </div>

    <!-- BANNIÈRE CRON -->
    <div class="cron-banner animate">
        <div class="cron-text">
            <h3>🔄 Libération  des chambres</h3>
        </div>
        <button class="btn-cron-white" onclick="libererChambres()">
       ▶ Exécuter maintenant
         </button>
    </div>

    <!-- DERNIÈRES RÉSERVATIONS -->
    <div class="section-header animate"><div class="section-title">Dernières réservations</div><a class="btn-see-all" href="reservation.php">Voir tout →</a></div>
    <div class="table-card animate">
        <table>
            <thead><tr><th>Référence</th><th>Client</th><th>Chambre</th><th>Arrivée</th><th>Départ</th><th>Montant</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach($last_bookings as $b): $badge=statusBadge($b['statut']); ?>
            <tr>
                <td class="td-ref"><?= htmlspecialchars($b['reference']??'RES-'.$b['id']) ?></td>
                <td><?= htmlspecialchars(($b['prenom']??'').' '.($b['nom']??'')) ?></td>
                <td><?= htmlspecialchars(($b['type_chambre']??'').' N°'.($b['numero_chambre']??'—')) ?></td>
                <td><?= fmtDate($b['date_arrivee']) ?></td>
                <td><?= fmtDate($b['date_depart']) ?></td>
                <td class="td-amount"><?= number_format($b['montant_total']??0,0) ?> DA</td>
                  <td>

<?php if ($b['statut'] === 'confirmee'): ?>

    <span style="
        background:#fdeaea;
        color:#d62828;
        padding:6px 14px;
        border-radius:20px;
        font-weight:bold;
    ">
        Réservée
    </span>

<?php else: ?>

    <form method="POST">

        <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">

        <button type="submit" name="action" value="confirmer"
            style="
                background:green;
                color:white;
                border:none;
                padding:8px 12px;
                border-radius:8px;
                cursor:pointer;
                font-weight:bold;
            ">
            Confirmer
        </button>

    </form>

<?php endif; ?>

</td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($last_bookings)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px;">Aucune réservation</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- TWO COL -->
    <div class="two-col">
        <div>
            <div class="section-header animate"><div class="section-title">État des chambres</div><a class="btn-see-all" href="chambres.php">Gérer →</a></div>
            <div class="table-card animate">
                <table>
                    <thead><tr><th>N°</th><th>Type</th><th>Prix/nuit</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach($rooms_list as $r):
                        $sc=$r['statut']==='disponible'?'sb-confirmed':($r['statut']==='reserve'?'sb-pending':'sb-cancelled');
                        $sl=$r['statut']==='disponible'?'✅ Dispo':($r['statut']==='reserve'?'⏳ Réservée':'🔧 Maint.');
                    ?>
                    <tr>
                        <td style="font-weight:500;">N°<?= $r['numero_chambre'] ?></td>
                        <td><?= htmlspecialchars($r['type_chambre']) ?></td>
                        <td class="td-amount"><?= number_format($r['prix_par_nuit'],0) ?> DA</td>
<td>

<?php

$room_id = $r['id'];

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM bookings
    WHERE room_id = ?
    AND statut='confirmee'
");

$stmt->execute([$room_id]);

$is_reserved = $stmt->fetchColumn();

?>

<?php if($is_reserved > 0): ?>

    <span style="
        background:#fdeaea;
        color:#d62828;
        padding:6px 14px;
        border-radius:20px;
        font-weight:bold;
    ">
        Indisponible
    </span>

<?php else: ?>

    <span style="
        background:#dff6dd;
        color:green;
        padding:6px 14px;
        border-radius:20px;
        font-weight:bold;
    ">
        Disponible
    </span>

<?php endif; ?>

</td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div>
            <div class="section-header animate"><div class="section-title">Clients récents</div><a class="btn-see-all" href="clients.php">Voir tout →</a></div>
            <div class="table-card animate">
                <?php foreach($last_clients as $c): $ci=strtoupper(substr($c['prenom']??'',0,1).substr($c['nom']??'',0,1)); ?>
                <div class="client-row">
                    <div class="cr-avatar"><?= $ci ?></div>
                    <div><div class="cr-name"><?= htmlspecialchars(($c['prenom']??'').' '.($c['nom']??'')) ?></div><div class="cr-email"><?= htmlspecialchars($c['email']??'') ?></div></div>
                    <div class="cr-date"><?= fmtDate($c['created_at']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div></div>
<script>
function libererChambres() {

    fetch('cron_liberer_chambres.php')
    .then(response => response.text())
    .then(data => {

        if (data.trim() === 'success') {

            alert('✅ Chambres libérées avec succès');

            location.reload();

        } else {

            alert('❌ Erreur');

        }

    })
    .catch(error => {
        alert('Erreur serveur');
        console.log(error);
    });
}
</script>
</body>
</html>