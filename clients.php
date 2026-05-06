<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$nom      = $_SESSION['nom'] ?? 'Admin';//
$parts    = explode(' ', $nom);
$initials = strtoupper(substr($parts[0],0,1).(isset($parts[1])?substr($parts[1],0,1):''));

$message = '';

// Supprimer client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $did = (int)$_POST['delete_id'];
    $pdo->prepare("DELETE FROM users WHERE id=:id AND role='client'")->execute([':id'=>$did]);
    $message = 'Client supprimé.';
}

$search = $_GET['q'] ?? '';
$params = [];
$where  = "WHERE role='client'";
if ($search) { $where .= ' AND (prenom LIKE :q OR nom LIKE :q OR email LIKE :q OR telephone LIKE :q)'; $params[':q'] = '%'.$search.'%'; }

$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY created_at DESC");
$stmt->execute($params);
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats par client
function getClientStats($pdo, $email) {
    $r = $pdo->prepare("SELECT COUNT(*) as nb, SUM(montant_total) as total FROM bookings WHERE email=:e AND statut!='annulee'");
    $r->execute([':e'=>$email]);
    return $r->fetch(PDO::FETCH_ASSOC);
}

function fmtDate($d){if(!$d)return'—';return date('d/m/Y',strtotime($d));}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Clients — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
   <link rel="stylesheet" href="clients.css"/>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand">
        <a class="brand-logo" href="dashboard.php">
            <div class="brand-icon">🏨</div>
            <div><div class="brand-name">Hôtel Étoile</div><div class="brand-sub">Administration</div></div>
        </a>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Principal</div>
        <a class="nav-link" href="dashboard.php"><div class="ni">📊</div> Dashboard</a>
        <a class="nav-link" href="chambres.php"><div class="ni">🛏</div> Chambres</a>
        <a class="nav-link active" href="clients.php"><div class="ni">👥</div> Clients</a>
       
    </nav>
    <div class="sidebar-bottom">
        <div class="admin-profile">
            <div class="ap-avatar"><?= $initials ?></div>
            <div><div class="ap-name"><?= htmlspecialchars($nom) ?></div><div class="ap-role">Administrateur</div></div>
            <a class="ap-logout" href="logout.php">🚪</a>
        </div>
    </div>
</div>
<div class="topbar">
    <div class="topbar-title">Gestion des clients</div>
    <span style="font-size:13px;color:var(--text-muted);"><?= count($clients) ?> client(s)</span>
</div>
<div class="main">
<div class="content">

    <div class="page-header">
        <div>
            <h1>Clients</h1>
            <p><?= count($clients) ?> client<?= count($clients)>1?'s':'' ?> inscrit<?= count($clients)>1?'s':'' ?></p>
        </div>
    </div>

    <?php if($message): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="GET" action="clients.php">
    <div class="search-bar">
        <input type="text" name="q" class="search-input" placeholder="🔍 Rechercher un client par nom, email, téléphone..." value="<?= htmlspecialchars($search) ?>"/>
        <button type="submit" class="btn-primary">Rechercher</button>
        <?php if($search): ?><a href="clients.php" style="padding:9px 16px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;color:var(--text-muted);text-decoration:none;">✕ Effacer</a><?php endif; ?>
    </div>
    </form>

    <?php if(empty($clients)): ?>
    <div class="empty-state">
        <div style="font-size:48px;">👥</div>
        <h3>Aucun client trouvé</h3>
        <p style="color:var(--text-muted);font-size:14px;">Aucun client ne correspond à votre recherche.</p>
    </div>
    <?php else: ?>
    <div class="clients-grid">
        <?php foreach($clients as $c):
            $ci = strtoupper(substr($c['prenom']??'',0,1).substr($c['nom']??'',0,1));
            $stats = getClientStats($pdo, $c['email']??'');
        ?>
        <div class="client-card">
            <div class="cc-header">
                <div class="cc-avatar"><?= $ci ?></div>
                <div>
                    <div class="cc-name"><?= htmlspecialchars(($c['prenom']??'').' '.($c['nom']??'')) ?></div>
                    <div class="cc-email"><?= htmlspecialchars($c['email']??'') ?></div>
                </div>
            </div>
            <div class="cc-info">
                <div class="cc-info-item">
                    <div class="cc-info-label">Téléphone</div>
                    <div class="cc-info-val"><?= htmlspecialchars($c['telephone']??'—') ?></div>
                </div>
                <div class="cc-info-item">
                    <div class="cc-info-label">Ville</div>
                    <div class="cc-info-val"><?= htmlspecialchars($c['ville']??'—') ?></div>
                </div>
                <div class="cc-info-item">
                    <div class="cc-info-label">Réservations</div>
                    <div class="cc-info-val" style="color:var(--blue);font-family:'Cormorant Garamond',serif;font-size:1.1rem;"><?= $stats['nb'] ?? 0 ?></div>
                </div>
                <div class="cc-info-item">
                    <div class="cc-info-label">Total dépensé</div>
                    <div class="cc-info-val" style="color:var(--gold-dark);font-family:'Cormorant Garamond',serif;font-size:1rem;"><?= number_format($stats['total']??0,0) ?> DA</div>
                </div>
            </div>
            <div class="cc-footer">
                <div class="cc-joined">Inscrit le <?= fmtDate($c['created_at']) ?></div>
                <form method="POST" onsubmit="return confirm('Supprimer ce client ?')">
                    <input type="hidden" name="delete_id" value="<?= $c['id'] ?>"/>
                    <button type="submit" class="btn-sm-red">🗑 Supprimer</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>
</div>
</body>
</html>