<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php'); exit;
}

$nom      = $_SESSION['nom'] ?? 'Admin';
$parts    = explode(' ', $nom);
$initials = strtoupper(substr($parts[0],0,1).(isset($parts[1])?substr($parts[1],0,1):''));
$message = ''; $erreur = '';

$upload_dir = 'uploads/chambres/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

function uploadImage($file, $dir) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','webp'])) return null;
    if ($file['size'] > 5*1024*1024) return null;
    $fname = 'room_'.uniqid().'.'.$ext;
    move_uploaded_file($file['tmp_name'], $dir.$fname);
    return $fname;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $numero = $_POST['numero_chambre'] ?? '';
        $type   = $_POST['type_chambre']   ?? 'Simple';
        $prix   = (float)($_POST['prix_par_nuit'] ?? 0);
        $cap    = (int)($_POST['capacite']  ?? 1);
        $desc   = trim($_POST['description'] ?? '');
        $statut = $_POST['statut'] ?? 'disponible';
        $image  = uploadImage($_FILES['image'] ?? null, $upload_dir);

        if (!$numero || !$prix) {
            $erreur = 'Champs obligatoires manquants.';
        } else {
            try {
                $pdo->prepare("INSERT INTO rooms (numero_chambre,type_chambre,prix_par_nuit,capacite,description,statut,image)
                               VALUES(:n,:t,:p,:c,:d,:s,:i)")
                    ->execute([':n'=>$numero,':t'=>$type,':p'=>$prix,':c'=>$cap,':d'=>$desc,':s'=>$statut,':i'=>$image]);
                $message = '✅ Chambre ajoutée !';
            } catch (PDOException $e) {
                $erreur = 'Erreur : ' . $e->getMessage();
            }
        }
    }

    if ($action === 'modifier') {
        $id     = (int)$_POST['room_id'];
        $numero = $_POST['numero_chambre'] ?? '';
        $type   = $_POST['type_chambre']   ?? 'Simple';
        $prix   = (float)($_POST['prix_par_nuit'] ?? 0);
        $cap    = (int)($_POST['capacite']  ?? 1);
        $desc   = trim($_POST['description'] ?? '');
        $statut = $_POST['statut'] ?? 'disponible';

        $old = $pdo->prepare("SELECT image FROM rooms WHERE id=:id");
        $old->execute([':id' => $id]);
        $old_img = $old->fetchColumn();

        $new_img = uploadImage($_FILES['image'] ?? null, $upload_dir);
        if ($new_img && $old_img && file_exists($upload_dir.$old_img)) {
            unlink($upload_dir.$old_img);
        }
        $img = $new_img ?? $old_img;

        try {
            $pdo->prepare("UPDATE rooms SET numero_chambre=:n,type_chambre=:t,prix_par_nuit=:p,
                           capacite=:c,description=:d,statut=:s,image=:i WHERE id=:id")
                ->execute([':n'=>$numero,':t'=>$type,':p'=>$prix,':c'=>$cap,':d'=>$desc,':s'=>$statut,':i'=>$img,':id'=>$id]);
            header('Location: chambres.php?msg='.urlencode('✅ Chambre modifiée !')); exit;
        } catch (PDOException $e) {
            $erreur = 'Erreur : ' . $e->getMessage();
        }
    }

   if ($action === 'supprimer') {
    $id = (int)$_POST['room_id'];

    // Vérifier toutes les tables liées
    $check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = :id");
    $check->execute([':id' => $id]);
    $nb = $check->fetchColumn();

    if ($nb > 0) {
        $erreur = "Impossible : cette chambre a $nb réservation(s).";
    } else {
        try {
            $img = $pdo->prepare("SELECT image FROM rooms WHERE id=:id");
            $img->execute([':id' => $id]);
            $f = $img->fetchColumn();
            if ($f && file_exists($upload_dir.$f)) unlink($upload_dir.$f);

            $pdo->prepare("DELETE FROM rooms WHERE id=:id")->execute([':id' => $id]);
            $message = '✅ Chambre supprimée.';

        } catch (PDOException $e) {
            // Affiche l'erreur exacte
            $erreur = '❌ Erreur SQL : ' . $e->getMessage();
        }
    }
}
} // ← FIN du bloc POST (manquait dans ton code !)

if (isset($_GET['msg'])) $message = $_GET['msg'];
$rooms = $pdo->query("SELECT * FROM rooms ORDER BY numero_chambre")->fetchAll(PDO::FETCH_ASSOC);
$edit_room = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    foreach ($rooms as $r) {
        if ($r['id'] == $eid) { $edit_room = $r; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Chambres — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="chambres.css"/>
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
        <a class="nav-link active" href="chambres.php"><div class="ni">🛏</div> Chambres</a>
        <a class="nav-link" href="clients.php"><div class="ni">👥</div> Clients</a>
        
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
    <span style="font-size:13px;color:var(--text-muted);"><?= count($rooms) ?> chambre(s)</span>
</div>

<div class="main"><div class="content">

    <div class="page-header">
        <div>
            <h1><?= $edit_room ? 'Modifier' : 'Chambres' ?></h1>
            <p><?= count($rooms) ?> chambre(s)</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="alert alert-error">⚠ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <div class="form-card">
        <div class="form-card-title">
            <?= $edit_room ? '✏️ Modifier N°' . $edit_room['numero_chambre'] : '➕ Ajouter une chambre' ?>
        </div>
        <form method="POST" action="chambres.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?= $edit_room ? 'modifier' : 'ajouter' ?>"/>
            <?php if ($edit_room): ?>
                <input type="hidden" name="room_id" value="<?= $edit_room['id'] ?>"/>
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group">
                    <label>N° chambre *</label>
                    <input type="text" name="numero_chambre" required value="<?= htmlspecialchars($edit_room['numero_chambre'] ?? '') ?>" placeholder="101"/>
                </div>
                <div class="form-group">
                    <label>Type *</label>
                    <select name="type_chambre">
                        <?php foreach (['Simple','Double','Deluxe','Suite'] as $t): ?>
                            <option value="<?= $t ?>" <?= ($edit_room['type_chambre'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Prix / nuit (DA) *</label>
                    <input type="number" name="prix_par_nuit" required min="0" value="<?= $edit_room['prix_par_nuit'] ?? '' ?>" placeholder="3500"/>
                </div>
                <div class="form-group">
                    <label>Capacité</label>
                    <input type="number" name="capacite" min="1" max="10" value="<?= $edit_room['capacite'] ?? 1 ?>"/>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select name="statut">
                        <option value="disponible"  <?= ($edit_room['statut'] ?? '') === 'disponible'  ? 'selected' : '' ?>>✅ Disponible</option>
                        <option value="reserve"     <?= ($edit_room['statut'] ?? '') === 'reserve'     ? 'selected' : '' ?>>⏳ Réservée</option>
                        <option value="maintenance" <?= ($edit_room['statut'] ?? '') === 'maintenance' ? 'selected' : '' ?>>🔧 Maintenance</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" rows="2"><?= htmlspecialchars($edit_room['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group full">
                    <label>Photo de la chambre</label>
                    <?php if ($edit_room && $edit_room['image']): ?>
                        <img src="uploads/chambres/<?= htmlspecialchars($edit_room['image']) ?>" class="current-img" alt="Photo actuelle"/>
                        <p style="font-size:11px;color:var(--text-muted);margin-bottom:8px;">Photo actuelle — sélectionnez une nouvelle pour la remplacer</p>
                    <?php endif; ?>
                    <div class="upload-zone">
                        <input type="file" name="image" accept="image/*" onchange="previewImg(this)"/>
                        <div class="uz-icon">📸</div>
                        <div class="uz-text">Cliquez ou glissez une photo ici</div>
                        <div class="uz-hint">JPG, PNG, WebP — max 5 MB</div>
                        <img class="img-preview" id="img-preview" src="" alt="Aperçu"/>
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="<?= $edit_room ? 'btn-gold' : 'btn-primary' ?>">
                    <?= $edit_room ? '💾 Enregistrer' : '➕ Ajouter' ?>
                </button>
                <?php if ($edit_room): ?>
                    <a class="btn-outline" href="chambres.php">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="rooms-grid">
    <?php foreach ($rooms as $r):
        $rb = $r['statut'] === 'disponible' ? 'rb-dispo' : ($r['statut'] === 'reserve' ? 'rb-reserve' : 'rb-maint');
        $rl = $r['statut'] === 'disponible' ? '✅ Disponible' : ($r['statut'] === 'reserve' ? '⏳ Réservée' : '🔧 Maintenance');
    ?>
    <div class="room-card">
        <div class="room-img">
            <?php if ($r['image']): ?>
                <img src="uploads/chambres/<?= htmlspecialchars($r['image']) ?>" alt="Chambre <?= $r['numero_chambre'] ?>"/>
            <?php else: ?>
                <div class="room-img-ph">🛏</div>
            <?php endif; ?>
            <span class="room-badge <?= $rb ?>"><?= $rl ?></span>
        </div>
        <div class="room-body">
            <div class="room-num">N°<?= htmlspecialchars($r['numero_chambre']) ?></div>
            <div class="room-type"><?= htmlspecialchars($r['type_chambre']) ?> · <?= $r['capacite'] ?> pers.</div>
            <div class="room-price">
                <?= number_format($r['prix_par_nuit'], 0) ?> DA
                <span style="font-size:11px;font-family:'DM Sans',sans-serif;font-weight:400;color:var(--text-muted);">/nuit</span>
            </div>
            <?php if ($r['description']): ?>
                <div class="room-desc"><?= htmlspecialchars($r['description']) ?></div>
            <?php endif; ?>
            <div class="room-actions">
                <a class="btn-sm btn-sm-blue" href="chambres.php?edit=<?= $r['id'] ?>">✏️ Modifier</a>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cette chambre ?')">
                    <input type="hidden" name="action" value="supprimer"/>
                    <input type="hidden" name="room_id" value="<?= $r['id'] ?>"/>
                    <button type="submit" class="btn-sm btn-sm-red">🗑</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

</div></div>

<script>
function previewImg(input) {
    const p = document.getElementById('img-preview');
    if (input.files && input.files[0]) {
        const r = new FileReader();
        r.onload = e => { p.src = e.target.result; p.style.display = 'block'; };
        r.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>