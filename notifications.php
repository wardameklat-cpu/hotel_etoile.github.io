<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); exit;
}

$user_id    = $_SESSION['user_id'];
$user_email = $_SESSION['hotel_user']['email'] ?? '';
$nom        = $_SESSION['nom'] ?? '';
$parts      = explode(' ', $nom);
$initials   = strtoupper(substr($parts[0],0,1).(isset($parts[1])?substr($parts[1],0,1):''));

// Marquer tout comme lu
if (isset($_GET['mark_all_read'])) {
    $pdo->prepare("UPDATE notifications SET lu=1 WHERE (user_id=:uid OR email=:email)")
        ->execute([':uid'=>$user_id, ':email'=>$user_email]);
    header('Location: notifications.php'); exit;
}

// Marquer une comme lue
if (isset($_GET['read'])) {
    $pdo->prepare("UPDATE notifications SET lu=1 WHERE id=:id")
        ->execute([':id'=>(int)$_GET['read']]);
    header('Location: notifications.php'); exit;
}

// Récupérer notifications
$notifs = $pdo->prepare("
    SELECT * FROM notifications
    WHERE user_id=:uid OR email=:email
    ORDER BY created_at DESC
    LIMIT 50
");
$notifs->execute([':uid'=>$user_id, ':email'=>$user_email]);
$notifications = $notifs->fetchAll(PDO::FETCH_ASSOC);

$non_lues = count(array_filter($notifications, fn($n) => !$n['lu']));

function fmtDate($d) {
    if (!$d) return '—';
    $ts = strtotime($d);
    $diff = time() - $ts;
    if ($diff < 60) return 'À l\'instant';
    if ($diff < 3600) return floor($diff/60).' min';
    if ($diff < 86400) return floor($diff/3600).'h';
    if ($diff < 604800) return floor($diff/86400).' jour(s)';
    return date('d/m/Y à H:i', $ts);
}

function notifIcon($type) {
    return match($type) {
        'reservation' => '🎉',
        'annulation'  => '❌',
        'rappel'      => '⏰',
        'info'        => 'ℹ️',
        default       => '🔔',
    };
}

function notifColor($type) {
    return match($type) {
        'reservation' => '#eaf3de',
        'annulation'  => '#fdecea',
        'rappel'      => '#f5e9c4',
        'info'        => '#e8f0f8',
        default       => '#f0f5fb',
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Notifications — Hôtel Étoile</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="notifications.css"/>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand"><a class="brand-logo" href="index.php"><div class="brand-icon">🏨</div><div><div class="brand-name">Hôtel Étoile</div><div class="brand-sub">Espace client</div></div></a></div>
    <nav class="sidebar-nav">
        <div class="nav-section">Menu</div>
        <a class="nav-link" href="index.php"><div class="ni">🏠</div> Accueil</a>
        <a class="nav-link" href="rooms.php"><div class="ni">🛏</div> Chambres</a>
        <a class="nav-link" href="booking.php"><div class="ni">➕</div> Réserver</a>
        <div class="nav-section">Mon compte</div>
        <a class="nav-link" href="profile.php"><div class="ni">📋</div> Réservations</a>
        <a class="nav-link active" href="notifications.php">
            <div class="ni">🔔</div> Notifications
            <?php if($non_lues > 0): ?><span class="nl-badge"><?= $non_lues ?></span><?php endif; ?>
        </a>
    </nav>
    <div class="sidebar-bottom">
        <div class="sp">
            <div class="sp-av"><?= $initials ?></div>
            <div><div class="sp-name"><?= htmlspecialchars($nom) ?></div><div class="sp-email"><?= htmlspecialchars($user_email) ?></div></div>
            <a class="sp-out" href="logout.php">🚪</a>
        </div>
    </div>
</div>
<div class="topbar">
    <div class="topbar-title">Notifications</div>
    <?php if($non_lues > 0): ?>
    <a class="btn-mark-all" href="notifications.php?mark_all_read=1">✓ Tout marquer comme lu</a>
    <?php endif; ?>
</div>
<div class="main"><div class="content">

    <div class="page-header">
        <div>
            <h1>Mes notifications</h1>
            <p><?= $non_lues ?> non lue<?= $non_lues>1?'s':'' ?> · <?= count($notifications) ?> au total</p>
        </div>
    </div>

    <?php if(empty($notifications)): ?>
    <div class="empty-state">
        <div style="font-size:48px;">🔔</div>
        <h3>Aucune notification</h3>
        <p>Vous recevrez des notifications lors de vos réservations.</p>
    </div>
    <?php else: ?>
    <div class="notif-list">
    <?php foreach($notifications as $n):
        $icon  = notifIcon($n['type']);
        $color = notifColor($n['type']);
        $unread = !$n['lu'];
    ?>
    <a class="notif-item <?= $unread?'unread':'' ?> type-<?= $n['type'] ?>"
       href="notifications.php?read=<?= $n['id'] ?>">
        <div class="ni-icon" style="background:<?= $color ?>;"><?= $icon ?></div>
        <div class="ni-content">
            <div class="ni-title"><?= htmlspecialchars($n['titre']) ?></div>
            <div class="ni-message"><?= nl2br(htmlspecialchars($n['message'])) ?></div>
            <div class="ni-time">🕐 <?= fmtDate($n['created_at']) ?></div>
        </div>
        <?php if($unread): ?><div class="ni-dot"></div><?php endif; ?>
    </a>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div></div>
</body>
</html>