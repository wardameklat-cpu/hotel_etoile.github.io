<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$nom      = $_SESSION['nom'] ?? 'Admin';
$parts    = explode(' ', $nom);
$initials = strtoupper(substr($parts[0],0,1).(isset($parts[1])?substr($parts[1],0,1):''));

$message = '';
$erreur  = '';

// ============================================================
// TRAITEMENT POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // AJOUTER
    if ($action === 'ajouter') {
        $numero      = trim($_POST['numero_chambre'] ?? '');
        $type        = $_POST['type_chambre'] ?? 'Simple';
        $prix        = (float)($_POST['prix_par_nuit'] ?? 0);
        $capacite    = (int)($_POST['capacite'] ?? 1);
        $description = trim($_POST['description'] ?? '');
        $statut      = $_POST['statut'] ?? 'disponible';

        if (!$numero || !$prix) {
            $erreur = 'Veuillez remplir tous les champs obligatoires.';
        } else {
            try {
                $pdo->prepare("
                    INSERT INTO rooms (numero_chambre, type_chambre, prix_par_nuit, capacite, description, statut)
                    VALUES (:num, :type, :prix, :cap, :desc, :statut)
                ")->execute([
                    ':num'    => $numero,
                    ':type'   => $type,
                    ':prix'   => $prix,
                    ':cap'    => $capacite,
                    ':desc'   => $description,
                    ':statut' => $statut,
                ]);
                $message = 'Chambre ajoutée avec succès !';
            } catch (PDOException $e) {
                $erreur = 'Erreur : ' . $e->getMessage();
            }
        }
    }

    // MODIFIER STATUT
    if ($action === 'statut') {
        $id     = (int)$_POST['room_id'];
        $statut = $_POST['statut'] ?? 'disponible';
        $pdo->prepare("UPDATE rooms SET statut=:s WHERE id=:id")->execute([':s'=>$statut,':id'=>$id]);
        $message = 'Statut mis à jour.';
    }

    // SUPPRIMER
    if ($action === 'supprimer') {
        $id = (int)$_POST['room_id'];
        $pdo->prepare("DELETE FROM rooms WHERE id=:id")->execute([':id'=>$id]);
        $message = 'Chambre supprimée.';
    }

    // MODIFIER
    if ($action === 'modifier') {
        $id          = (int)$_POST['room_id'];
        $numero      = trim($_POST['numero_chambre'] ?? '');
        $type        = $_POST['type_chambre'] ?? 'Simple';
        $prix        = (float)($_POST['prix_par_nuit'] ?? 0);
        $capacite    = (int)($_POST['capacite'] ?? 1);
        $description = trim($_POST['description'] ?? '');
        $statut      = $_POST['statut'] ?? 'disponible';
        $pdo->prepare("
            UPDATE rooms SET numero_chambre=:num, type_chambre=:type, prix_par_nuit=:prix,
            capacite=:cap, description=:desc, statut=:statut WHERE id=:id
        ")->execute([':num'=>$numero,':type'=>$type,':prix'=>$prix,':cap'=>$capacite,':desc'=>$description,':statut'=>$statut,':id'=>$id]);
        $message = 'Chambre modifiée avec succès.';
    }
}

// Récupérer toutes les chambres
$rooms = $pdo->query("SELECT * FROM rooms ORDER BY numero_chambre")->fetchAll(PDO::FETCH_ASSOC);
$edit_room = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    foreach($rooms as $r) { if($r['id']==$eid) { $edit_room=$r; break; } }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Chambres — Admin Hôtel Étoile</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{
            --blue:#1a3a5c;--blue-mid:#2a5a8c;--blue-light:#e8f0f8;--blue-pale:#f0f5fb;
            --gold:#c9a227;--gold-light:#f5e9c4;--gold-dark:#9b7a10;
            --cream:#faf8f3;--white:#fff;
            --text:#1a1a1a;--text-mid:#4a4a4a;--text-muted:#888;
            --border:#e8e2d5;--radius:12px;--radius-lg:18px;
            --sidebar:240px;--error:#c0392b;--success:#27ae60;
        }
        body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--text);min-height:100vh}
        .sidebar{position:fixed;top:0;left:0;bottom:0;width:var(--sidebar);background:var(--blue);display:flex;flex-direction:column;z-index:100;overflow-y:auto}
        .sidebar-brand{padding:20px 20px 16px;border-bottom:1px solid rgba(255,255,255,.1)}
        .brand-logo{display:flex;align-items:center;gap:10px;text-decoration:none}
        .brand-icon{width:36px;height:36px;background:var(--gold);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px}
        .brand-name{font-family:'Cormorant Garamond',serif;font-size:1.2rem;font-weight:600;color:#fff}
        .brand-sub{font-size:10px;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.1em}
        .sidebar-nav{flex:1;padding:16px 0}
        .nav-section{font-size:10px;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.3);padding:0 20px;margin:16px 0 6px}
        .nav-link{display:flex;align-items:center;gap:12px;padding:10px 20px;font-size:14px;color:rgba(255,255,255,.7);text-decoration:none;transition:all .2s;border-left:3px solid transparent}
        .nav-link:hover{background:rgba(255,255,255,.08);color:#fff}
        .nav-link.active{background:rgba(255,255,255,.12);color:#fff;border-left-color:var(--gold);font-weight:500}
        .nav-link .ni{width:28px;height:28px;border-radius:7px;background:rgba(255,255,255,.08);display:flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0}
        .nav-link.active .ni{background:rgba(201,162,39,.2)}
        .sidebar-bottom{padding:16px 20px;border-top:1px solid rgba(255,255,255,.1)}
        .admin-profile{display:flex;align-items:center;gap:10px}
        .ap-avatar{width:34px;height:34px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:#fff;flex-shrink:0}
        .ap-name{font-size:13px;color:#fff;font-weight:500}
        .ap-role{font-size:10px;color:rgba(255,255,255,.4)}
        .ap-logout{margin-left:auto;font-size:15px;opacity:.4;cursor:pointer;transition:opacity .2s;text-decoration:none}
        .ap-logout:hover{opacity:1}
        .topbar{position:fixed;top:0;left:var(--sidebar);right:0;height:62px;background:var(--white);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 28px;z-index:50}
        .topbar-title{font-family:'Cormorant Garamond',serif;font-size:1.2rem;font-weight:500;color:var(--blue)}
        .main{margin-left:var(--sidebar);padding-top:62px}
        .content{padding:28px 28px 60px}

        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
        .page-header h1{font-family:'Cormorant Garamond',serif;font-size:1.8rem;font-weight:500;color:var(--blue)}
        .page-header p{font-size:14px;color:var(--text-muted)}

        .alert{padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:20px;display:flex;align-items:center;gap:8px}
        .alert-success{background:#eaf3de;color:var(--success);border:1px solid #c3e09b}
        .alert-error{background:#fdecea;color:var(--error);border:1px solid #f5b8b8}

        /* FORM CARD */
        .form-card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-bottom:24px}
        .form-card-title{font-family:'Cormorant Garamond',serif;font-size:1.2rem;font-weight:500;color:var(--blue);margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid var(--border)}
        .form-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px}
        .form-grid .full{grid-column:1/-1}
        .form-group{display:flex;flex-direction:column;gap:5px}
        .form-group label{font-size:12px;font-weight:500;color:var(--text)}
        .form-group input,.form-group select,.form-group textarea{padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);background:var(--white);outline:none;transition:border .2s}
        .form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--blue);box-shadow:0 0 0 3px rgba(26,58,92,.07)}
        .form-actions{display:flex;gap:10px;margin-top:16px}
        .btn-primary{padding:10px 24px;background:var(--blue);color:#fff;border:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;transition:background .2s}
        .btn-primary:hover{background:var(--blue-mid)}
        .btn-gold{padding:10px 24px;background:var(--gold);color:#fff;border:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;transition:background .2s}
        .btn-gold:hover{background:var(--gold-dark)}
        .btn-outline{padding:10px 20px;background:var(--white);color:var(--text-mid);border:1.5px solid var(--border);border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;cursor:pointer;transition:all .2s;text-decoration:none;display:inline-block}
        .btn-outline:hover{border-color:var(--blue);color:var(--blue)}

        /* TABLE */
        .table-card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden}
        table{width:100%;border-collapse:collapse}
        th{padding:12px 16px;text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);background:var(--cream);border-bottom:1px solid var(--border)}
        td{padding:12px 16px;font-size:13px;color:var(--text-mid);border-bottom:1px solid var(--border)}
        tr:last-child td{border-bottom:none}
        tr:hover td{background:var(--blue-pale)}
        .status-badge{padding:3px 10px;border-radius:99px;font-size:11px;font-weight:600}
        .sb-confirmed{background:#eaf3de;color:#27ae60}
        .sb-pending{background:var(--gold-light);color:var(--gold-dark)}
        .sb-cancelled{background:#fdecea;color:#c0392b}
        .action-btns{display:flex;gap:6px}
        .btn-sm{padding:5px 12px;border-radius:7px;font-size:12px;font-family:'DM Sans',sans-serif;cursor:pointer;border:1.5px solid transparent;font-weight:500;transition:all .2s}
        .btn-sm-blue{background:var(--blue-light);color:var(--blue)}.btn-sm-blue:hover{background:var(--blue);color:#fff}
        .btn-sm-red{background:#fdecea;color:#c0392b}.btn-sm-red:hover{background:#c0392b;color:#fff}
        .btn-sm-gold{background:var(--gold-light);color:var(--gold-dark)}.btn-sm-gold:hover{background:var(--gold);color:#fff}
        select.statut-select{padding:4px 8px;border:1.5px solid var(--border);border-radius:7px;font-size:12px;font-family:'DM Sans',sans-serif;background:var(--white);color:var(--text);cursor:pointer}
    </style>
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
        <a class="nav-link" href="reservation.php"><div class="ni">📋</div> Réservations</a>
        <a class="nav-link active" href="chambres.php"><div class="ni">🛏</div> Chambres</a>
        <a class="nav-link" href="clients.php"><div class="ni">👥</div> Clients</a>
        <div class="nav-section">Site</div>
        <a class="nav-link" href="index.php"><div class="ni">🌐</div> Voir le site</a>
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
    <div class="topbar-title">Gestion des chambres</div>
</div>
<div class="main">
<div class="content">

    <div class="page-header">
        <div>
            <h1><?= $edit_room ? 'Modifier la chambre' : 'Chambres' ?></h1>
            <p><?= count($rooms) ?> chambre<?= count($rooms)>1?'s':'' ?> au total</p>
        </div>
    </div>

    <?php if($message): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if($erreur): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <!-- FORMULAIRE AJOUTER / MODIFIER -->
    <div class="form-card">
        <div class="form-card-title"><?= $edit_room ? '✏️ Modifier la chambre N°'.$edit_room['numero_chambre'] : '➕ Ajouter une nouvelle chambre' ?></div>
        <form method="POST" action="chambres.php">
            <input type="hidden" name="action" value="<?= $edit_room ? 'modifier' : 'ajouter' ?>"/>
            <?php if($edit_room): ?>
            <input type="hidden" name="room_id" value="<?= $edit_room['id'] ?>"/>
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group">
                    <label>N° de chambre *</label>
                    <input type="text" name="numero_chambre" placeholder="Ex: 101" required
                           value="<?= htmlspecialchars($edit_room['numero_chambre'] ?? '') ?>"/>
                </div>
                <div class="form-group">
                    <label>Type de chambre *</label>
                    <select name="type_chambre">
                        <?php foreach(['Simple','Double','Deluxe','Suite'] as $t): ?>
                        <option value="<?= $t ?>" <?= ($edit_room['type_chambre']??'')===$t?'selected':'' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Prix par nuit (DA) *</label>
                    <input type="number" name="prix_par_nuit" placeholder="Ex: 3500" required min="0"
                           value="<?= $edit_room['prix_par_nuit'] ?? '' ?>"/>
                </div>
                <div class="form-group">
                    <label>Capacité (personnes)</label>
                    <input type="number" name="capacite" min="1" max="10"
                           value="<?= $edit_room['capacite'] ?? 1 ?>"/>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select name="statut">
                        <option value="disponible" <?= ($edit_room['statut']??'')==='disponible'?'selected':'' ?>>Disponible</option>
                        <option value="reserve" <?= ($edit_room['statut']??'')==='reserve'?'selected':'' ?>>Réservée</option>
                        <option value="maintenance" <?= ($edit_room['statut']??'')==='maintenance'?'selected':'' ?>>Maintenance</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" rows="2" placeholder="Description de la chambre..."><?= htmlspecialchars($edit_room['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="<?= $edit_room ? 'btn-gold' : 'btn-primary' ?>">
                    <?= $edit_room ? '💾 Enregistrer les modifications' : '➕ Ajouter la chambre' ?>
                </button>
                <?php if($edit_room): ?>
                <a class="btn-outline" href="chambres.php">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- LISTE DES CHAMBRES -->
    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Type</th>
                    <th>Prix / nuit</th>
                    <th>Capacité</th>
                    <th>Description</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($rooms as $r):
                $sc = $r['statut']==='disponible'?'sb-confirmed':($r['statut']==='reserve'?'sb-pending':'sb-cancelled');
                $sl = $r['statut']==='disponible'?'✅ Disponible':($r['statut']==='reserve'?'⏳ Réservée':'🔧 Maintenance');
            ?>
            <tr>
                <td style="font-weight:600;color:var(--blue);">N°<?= htmlspecialchars($r['numero_chambre']) ?></td>
                <td><?= htmlspecialchars($r['type_chambre']) ?></td>
                <td style="font-family:'Cormorant Garamond',serif;font-size:1rem;font-weight:600;color:var(--blue);"><?= number_format($r['prix_par_nuit'],0) ?> DA</td>
                <td><?= $r['capacite'] ?> pers.</td>
                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars(substr($r['description']??'',0,50)) ?></td>
                <td><span class="status-badge <?= $sc ?>"><?= $sl ?></span></td>
                <td>
                    <div class="action-btns">
                        <a class="btn-sm btn-sm-blue" href="chambres.php?edit=<?= $r['id'] ?>">✏️ Modifier</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cette chambre ?')">
                            <input type="hidden" name="action" value="supprimer"/>
                            <input type="hidden" name="room_id" value="<?= $r['id'] ?>"/>
                            <button type="submit" class="btn-sm btn-sm-red">🗑 Supprimer</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($rooms)): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px;">Aucune chambre</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>
</div>
</body>
</html>