<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'database.php';

// Récupérer les chambres disponibles
$rooms_stmt = $pdo->query("SELECT * FROM rooms WHERE statut='disponible' ORDER BY prix_par_nuit ASC");
$rooms = $rooms_stmt->fetchAll(PDO::FETCH_ASSOC);

// Chambre pré-sélectionnée via URL ?room_id=X
$preselect = isset($_GET['room_id']) ? (int)$_GET['room_id'] : null;

$erreur = '';
$succes = false;
$ref    = '';

// ============================================================
// TRAITEMENT POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $room_id       = (int)($_POST['room_id'] ?? 0);
    $prenom        = trim($_POST['prenom'] ?? '');
    $nom           = trim($_POST['nom'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $telephone     = trim($_POST['telephone'] ?? '');
    $nationalite   = trim($_POST['nationalite'] ?? 'Algérienne');
    $date_arrivee  = $_POST['date_arrivee'] ?? '';
    $date_depart   = $_POST['date_depart'] ?? '';
    $nb_personnes  = (int)($_POST['nb_personnes'] ?? 1);
    $heure_arrivee = $_POST['heure_arrivee'] ?? 'Flexible';
    $opt_dejeuner  = !empty($_POST['opt_dejeuner']) ? 1 : 0;
    $opt_clim      = !empty($_POST['opt_clim']) ? 1 : 0;
    $opt_parking   = !empty($_POST['opt_parking']) ? 1 : 0;
    $opt_navette   = !empty($_POST['opt_navette']) ? 1 : 0;
    $mode_paiement = $_POST['mode_paiement'] ?? 'hotel';
    $demandes      = trim($_POST['demandes'] ?? '');
    $montant_total = (float)($_POST['montant_total'] ?? 0);

    if (!$room_id || !$date_arrivee || !$date_depart) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (new DateTime($date_depart) <= new DateTime($date_arrivee)) {
        $erreur = "La date de départ doit être après la date d'arrivée.";
    } else {
        try {
            $nb_nuits = (new DateTime($date_arrivee))->diff(new DateTime($date_depart))->days;
            $ref = 'RES-' . strtoupper(substr(md5(uniqid()), 0, 8));

            $stmt = $pdo->prepare("
                INSERT INTO bookings
                (reference, user_id, room_id, prenom, nom, email, telephone, nationalite,
                 date_arrivee, date_depart, nb_nuits, nb_personnes, heure_arrivee,
                 option_dejeuner, option_clim, option_parking, option_navette,
                 mode_paiement, demandes_speciales, montant_total, statut)
                VALUES
                (:ref, NULL, :room_id, :prenom, :nom, :email, :telephone, :nationalite,
                 :date_arrivee, :date_depart, :nb_nuits, :nb_personnes, :heure_arrivee,
                 :opt_dejeuner, :opt_clim, :opt_parking, :opt_navette,
                 :mode_paiement, :demandes, :montant_total, 'en_attente')
            ");

            $stmt->execute([
                ':ref'           => $ref,
                ':room_id'       => $room_id,
                ':prenom'        => $prenom,
                ':nom'           => $nom,
                ':email'         => $email,
                ':telephone'     => $telephone,
                ':nationalite'   => $nationalite,
                ':date_arrivee'  => $date_arrivee,
                ':date_depart'   => $date_depart,
                ':nb_nuits'      => $nb_nuits,
                ':nb_personnes'  => $nb_personnes,
                ':heure_arrivee' => $heure_arrivee,
                ':opt_dejeuner'  => $opt_dejeuner,
                ':opt_clim'      => $opt_clim,
                ':opt_parking'   => $opt_parking,
                ':opt_navette'   => $opt_navette,
                ':mode_paiement' => $mode_paiement,
                ':demandes'      => $demandes,
                ':montant_total' => $montant_total,
            ]);

            // Marquer la chambre comme réservée
            $pdo->prepare("UPDATE rooms SET statut='reserve' WHERE id=:id")
                ->execute([':id' => $room_id]);

            // ✅ Notification réservation
            $room_info = $pdo->prepare("SELECT type_chambre, numero_chambre FROM rooms WHERE id=:id");
            $room_info->execute([':id' => $room_id]);
            $rinfo = $room_info->fetch(PDO::FETCH_ASSOC);
            $chambre_label = ($rinfo['type_chambre'] ?? 'Chambre') . ' N°' . ($rinfo['numero_chambre'] ?? '');
            $notif_titre = '🎉 Réservation confirmée — ' . $chambre_label;
            $notif_msg = "Bonjour $prenom,\n\nRéférence : $ref\nChambre : $chambre_label\nArrivée : " . date('d/m/Y', strtotime($date_arrivee)) . "\nDépart : " . date('d/m/Y', strtotime($date_depart)) . "\nTotal : " . number_format($montant_total, 0) . " DA\n\nMerci pour votre confiance !";

            $pdo->prepare("INSERT INTO notifications (user_id, email, titre, message, type, lu) VALUES (:uid, :email, :titre, :message, 'reservation', 0)")
                ->execute([
                    ':uid'     => $_SESSION['user_id'] ?? null,
                    ':email'   => $email,
                    ':titre'   => $notif_titre,
                    ':message' => $notif_msg,
                ]);

            $succes = true;

        } catch (PDOException $e) {
            $erreur = 'Erreur : ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Réservation — Hôtel Étoile</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="booking.css" />
</head>
<body>

<nav>
    <a class="nav-brand" href="index.php">
        <div class="logo">🏨</div>
        <span>Hôtel Étoile</span>
    </a>
    <div class="nav-right">
        <a class="nav-link" href="rooms.php">← Chambres</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="font-size:13px;color:var(--text-mid);">👤 <?= htmlspecialchars($_SESSION['nom'] ?? '') ?></span>
            <a class="btn-nav" href="logout.php">Déconnexion</a>
        <?php else: ?>
            <a class="btn-nav" href="login.php">Se connecter</a>
        <?php endif; ?>
    </div>
</nav>

<div class="page-hero">
    <div class="page-hero-inner">
        <div class="breadcrumb">
            <a href="index.php">Accueil</a> ›
            <a href="chambres.php">Chambres</a> ›
            <span>Réservation</span>
        </div>
        <h1>Réserver une chambre</h1>
        <p>Suivez les étapes pour finaliser votre réservation en toute simplicité.</p>
    </div>
</div>

<!-- STEPS BAR -->
<div class="steps-bar">
    <div class="steps-inner">
        <div class="step-item active" id="si-1"><div class="step-dot">1</div><span>Chambre</span></div>
        <div class="step-connector" id="sc-1"></div>
        <div class="step-item" id="si-2"><div class="step-dot">2</div><span>Dates & Options</span></div>
        <div class="step-connector" id="sc-2"></div>
        <div class="step-item" id="si-3"><div class="step-dot">3</div><span>Vos infos</span></div>
        <div class="step-connector" id="sc-3"></div>
        <div class="step-item" id="si-4"><div class="step-dot">4</div><span>Confirmation</span></div>
    </div>
</div>

<div class="resa-layout">
<div class="resa-form">

<?php if ($succes): ?>
<!-- ✅ SUCCESS -->
<div class="form-card">
    <div class="success-wrap">
        <span class="success-icon">🎉</span>
        <h2>Réservation confirmée !</h2>
        <p>Votre réservation a bien été envoyée avec succès.<br><br>

⏳ Elle est actuellement <strong>en attente de confirmation</strong>
de la part de l’administrateur de l’hôtel.</p>
        <div class="success-ref">
            <small>Numéro de réservation</small>
            <?= htmlspecialchars($ref) ?>
        </div>
        <br/>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:12px;">
            <a href="index.php" class="btn-next" style="text-decoration:none;display:inline-block;padding:10px 24px;width:auto;">Retour à l'accueil</a>
            <a href="rooms.php" class="btn-back" style="text-decoration:none;display:inline-block;padding:10px 24px;">Voir d'autres chambres</a>
        </div>
    </div>
</div>

<?php else: ?>

<?php if ($erreur): ?>
<div class="alert alert-error show">⚠ <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<?php if (empty($rooms)): ?>
<!-- Aucune chambre disponible -->
<div class="form-card">
    <div class="no-rooms">
        <div class="nr-icon">🛏</div>
        <p>Aucune chambre disponible pour le moment.<br/>
        Veuillez <a href="index.php" style="color:var(--blue);">contacter l'hôtel</a> ou revenir plus tard.</p>
    </div>
</div>
<?php else: ?>

<!-- STEP 1 : CHAMBRE -->
<div class="step-panel active" id="panel-1">
    <div class="form-card">
        <div class="form-card-title">🛏 Choisissez votre chambre</div>
        <div class="alert alert-error" id="err-1">⚠ Veuillez sélectionner une chambre.</div>

<div class="room-picker">
<?php foreach ($rooms as $room): ?>

<div class="room-pick-card <?= ($preselect == $room['id']) ? 'selected' : '' ?>"
     id="rpc-<?= $room['id'] ?>"
     onclick="selectRoom(
        <?= $room['id'] ?>,
        <?= $room['prix_par_nuit'] ?>,
        '<?= addslashes($room['type_chambre']) ?> N°<?= $room['numero_chambre'] ?>',
        'uploads/chambres/<?= $room['image'] ?>'
     )">

    <!-- IMAGE CHAMBRE -->
<img src="uploads/chambres/<?= htmlspecialchars($room['image']) ?>"

         style="
            width:100%;
            height:180px;
            object-fit:cover;
            border-radius:12px;
            margin-bottom:12px;
         ">

    <div class="rpc-top">
        <div class="rpc-name">
            <?= htmlspecialchars($room['type_chambre']) ?>
            N°<?= $room['numero_chambre'] ?>
        </div>

        <span class="rpc-badge">Libre</span>
    </div>

    <div class="rpc-feats">
        👥 <?= $room['capacite'] ?> pers.<br>
        <?= htmlspecialchars(substr($room['description'] ?? '', 0, 50)) ?>...
    </div>

    <div class="rpc-price">
        <?= number_format($room['prix_par_nuit'], 0) ?> DA
        <small>/ nuit</small>
    </div>

</div>

<?php endforeach; ?>



</div>

    </div>
    <div class="form-actions">
        <button class="btn-next" onclick="goStep(2)">Continuer →</button>
    </div>
</div>

<!-- STEP 2 : DATES & OPTIONS -->
<div class="step-panel" id="panel-2">
    <div class="form-card">
        <div class="form-card-title">📅 Dates de séjour</div>
        <div class="form-grid">
            <div class="form-group" id="fg-arrivee">
                <label>Date d'arrivée <span class="req">*</span></label>
                <input type="date" id="arrivee" onchange="calcTotal()" />
                <span class="err-msg">Date d'arrivée requise</span>
            </div>
            <div class="form-group" id="fg-depart">
                <label>Date de départ <span class="req">*</span></label>
                <input type="date" id="depart" onchange="calcTotal()" />
                <span class="err-msg">Date de départ requise</span>
            </div>
            <div class="form-group">
                <label>Nombre de personnes</label>
                <select id="nb-pers" onchange="calcTotal()">
                    <option value="1">1 personne</option>
                    <option value="2" selected>2 personnes</option>
                    <option value="3">3 personnes</option>
                    <option value="4">4 personnes</option>
                </select>
            </div>
            <div class="form-group">
                <label>Heure d'arrivée estimée</label>
                <select id="heure-arrivee">
                    <option>Flexible</option>
                    <option>Avant 12h</option>
                    <option selected>12h — 15h</option>
                    <option>15h — 18h</option>
                    <option>Après 18h</option>
                </select>
            </div>
        </div>
    </div>
    <div class="form-card">
        <div class="form-card-title">✨ Options supplémentaires</div>
        <div class="options-grid">
            <label class="option-card" id="opt-dejeuner">
                <input type="checkbox" id="cb-dejeuner" onchange="toggleOption('opt-dejeuner','cb-dejeuner');calcTotal()"/>
                <span class="option-icon">☕</span>
                <div class="option-info"><div class="opt-name">Petit-déjeuner</div><div class="opt-price">+500 DA / pers. / nuit</div></div>
            </label>
            <label class="option-card" id="opt-clim">
                <input type="checkbox" id="cb-clim" onchange="toggleOption('opt-clim','cb-clim');calcTotal()"/>
                <span class="option-icon">❄️</span>
                <div class="option-info"><div class="opt-name">Climatisation</div><div class="opt-price">+300 DA / nuit</div></div>
            </label>
            <label class="option-card" id="opt-parking">
                <input type="checkbox" id="cb-parking" onchange="toggleOption('opt-parking','cb-parking');calcTotal()"/>
                <span class="option-icon">🅿️</span>
                <div class="option-info"><div class="opt-name">Parking</div><div class="opt-price">+200 DA / nuit</div></div>
            </label>
            <label class="option-card" id="opt-navette">
                <input type="checkbox" id="cb-navette" onchange="toggleOption('opt-navette','cb-navette');calcTotal()"/>
                <span class="option-icon">🚌</span>
                <div class="option-info"><div class="opt-name">Navette aéroport</div><div class="opt-price">+1 200 DA</div></div>
            </label>
        </div>
    </div>
    <div class="alert alert-error" id="err-2"></div>
    <div class="form-actions">
        <button class="btn-back" onclick="goStep(1)">← Retour</button>
        <button class="btn-next" onclick="goStep(3)">Continuer →</button>
    </div>
</div>

<!-- STEP 3 : INFOS CLIENT -->
<div class="step-panel" id="panel-3">
    <div class="form-card">
        <div class="form-card-title">👤 Informations du séjour</div>
        <div class="form-grid">
            <div class="form-group" id="fg-prenom">
                <label>Prénom <span class="req">*</span></label>
                <input type="text" id="prenom" placeholder="Ahmed"
                       value="<?= htmlspecialchars($_SESSION['prenom'] ?? '') ?>" />
                <span class="err-msg">Prénom requis</span>
            </div>
            <div class="form-group" id="fg-nom">
                <label>Nom <span class="req">*</span></label>
                <input type="text" id="nom" placeholder="Benali"
                       value="<?= htmlspecialchars($_SESSION['nom'] ?? '') ?>" />
                <span class="err-msg">Nom requis</span>
            </div>
            <div class="form-group full" id="fg-email">
                <label>Email <span class="req">*</span></label>
                <input type="email" id="email" placeholder="ahmed@example.com"
                       value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>" />
                <span class="err-msg">Email invalide</span>
            </div>
            <div class="form-group" id="fg-tel">
                <label>Téléphone <span class="req">*</span></label>
                <input type="tel" id="tel" placeholder="0555 12 34 56"
                       value="<?= htmlspecialchars($_SESSION['telephone'] ?? '') ?>" />
                <span class="err-msg">Numéro invalide</span>
            </div>
            <div class="form-group">
                <label>Nationalité</label>
                <select id="nationalite">
                    <option selected>Algérienne</option>
                    <option>Française</option>
                    <option>Marocaine</option>
                    <option>Tunisienne</option>
                    <option>Autre</option>
                </select>
            </div>
            <div class="form-group full">
                <label>Demandes spéciales</label>
                <textarea id="demandes" rows="3" placeholder="Ex : chambre calme, lit bébé…" style="resize:vertical;"></textarea>
            </div>
        </div>
    </div>
    <div class="alert alert-error" id="err-3"></div>
    <div class="form-actions">
        <button class="btn-back" onclick="goStep(2)">← Retour</button>
        <button class="btn-next" onclick="goStep(4)">Continuer →</button>
    </div>
</div>

<!-- STEP 4 : CONFIRMATION -->
<div class="step-panel" id="panel-4">
    <div class="form-card">
        <div class="form-card-title">✅ Récapitulatif</div>
        <div class="recap-block" id="recap-content"></div>

       
        <div style="display:flex;align-items:flex-start;gap:10px;padding:14px;background:var(--cream);border-radius:8px;border:1px solid var(--border);">
            <input type="checkbox" id="cgu-resa" style="margin-top:2px;accent-color:var(--blue);width:15px;height:15px;" />
            <label for="cgu-resa" style="font-size:13px;color:var(--text-muted);cursor:pointer;line-height:1.6;">
                J'accepte les <a href="#" style="color:var(--blue);">Conditions de réservation</a> de l'Hôtel Étoile. <span style="color:var(--error);">*</span>
            </label>
        </div>
    </div>

    <!-- FORMULAIRE PHP CACHÉ -->
    <form method="POST" action="booking.php" id="booking-form" style="display:none">
        <input type="hidden" name="room_id"        id="f-room-id" />
        <input type="hidden" name="prenom"          id="f-prenom" />
        <input type="hidden" name="nom"             id="f-nom" />
        <input type="hidden" name="email"           id="f-email" />
        <input type="hidden" name="telephone"       id="f-tel" />
        <input type="hidden" name="nationalite"     id="f-nationalite" />
        <input type="hidden" name="date_arrivee"    id="f-arrivee" />
        <input type="hidden" name="date_depart"     id="f-depart" />
        <input type="hidden" name="nb_personnes"    id="f-pers" />
        <input type="hidden" name="heure_arrivee"   id="f-heure" />
        <input type="hidden" name="opt_dejeuner"    id="f-dejeuner" />
        <input type="hidden" name="opt_clim"        id="f-clim" />
        <input type="hidden" name="opt_parking"     id="f-parking" />
        <input type="hidden" name="opt_navette"     id="f-navette" />
        <input type="hidden" name="mode_paiement"   id="f-paiement" value="hotel" />
        <input type="hidden" name="demandes"        id="f-demandes" />
        <input type="hidden" name="montant_total"   id="f-total" />
    </form>

    <div class="alert alert-error" id="err-4"></div>
    <div class="form-actions">
        <button class="btn-back" onclick="goStep(3)">← Retour</button>
        <button class="btn-next" id="btn-confirm" onclick="confirmResa()" style="background:var(--gold);">Confirmer la réservation ✓</button>
    </div>
</div>

<?php endif; // fin empty($rooms) ?>
<?php endif; // fin succes ?>

</div><!-- /resa-form -->

<!-- SIDEBAR SUMMARY -->
<aside class="resa-summary" id="resa-summary">
    <div class="summary-card">
        <div class="sum-header">
            <h3>Votre sélection</h3>
            <p>Récapitulatif en temps réel</p>
        </div>
        <div class="sum-body">
          
<div class="sum-room-thumb">
    <img id="summaryRoomImage"
         src="uploads/chambres/<?= htmlspecialchars($rooms[0]['image']) ?>"
         style="
            width:100%;
            height:100%;
            object-fit:cover;
            border-radius:0;
         ">
</div>
  <div class="sum-row"><span>Chambre</span><strong id="sum-room-name">—</strong></div>
            <div class="sum-row"><span>Arrivée</span><strong id="sum-arrivee">—</strong></div>
            <div class="sum-row"><span>Départ</span><strong id="sum-depart">—</strong></div>
            <div class="sum-row"><span>Personnes</span><strong id="sum-pers">—</strong></div>
            <!-- <div class="sum-row" id="row-dejeuner" style="display:none"><span>Petit-déjeuner</span><strong id="sum-dejeuner">—</strong></div>
            <div class="sum-row" id="row-clim" style="display:none"><span>Climatisation</span><strong id="sum-clim">—</strong></div>
            <div class="sum-row" id="row-parking" style="display:none"><span>Parking</span><strong id="sum-parking">—</strong></div>
            <div class="sum-row" id="row-navette" style="display:none"><    span>Navette aéroport</span><strong id="sum-navette">—</strong></div> -->



        <div class="sum-total">
            <div class="sum-total-row">
                <span class="sum-total-label">Total estimé</span>
                <span class="sum-total-val" id="sum-total">—</span>
            </div>
            <div class="sum-nights" id="sum-nights"></div>
        </div>
    </div>
</aside>
</div><!-- /resa-layout -->

<script>
let state = {
    step:1, roomId:null, roomPrice:0, roomName:'—',
    arrivee:'', depart:'', nights:0, pers:2,
    opts:{dejeuner:false,clim:false,parking:false,navette:false},
    payMode:'hotel'
};

<?php
if ($preselect && !empty($rooms)):
    $pr = array_values(array_filter($rooms, fn($r) => $r['id'] == $preselect));
    if (!empty($pr)):
        $pr = $pr[0];
?>
window.addEventListener('DOMContentLoaded', () => {
   
selectRoom(
    <?= $pr['id'] ?>,
    <?= $pr['prix_par_nuit'] ?>,
    '<?= addslashes($pr['type_chambre']) ?> N°<?= $pr['numero_chambre'] ?>',
    'uploads/chambres/<?= $pr['image'] ?>'
);


<?php endif; endif; ?>

function selectRoom(id, price, name, image) {

    state.roomId = id;
    state.roomPrice = price;
    state.roomName = name;

    document.querySelectorAll('.room-pick-card').forEach(c=>{
        c.classList.remove('selected');
    });

    const card = document.getElementById('rpc-' + id);

    if(card){
        card.classList.add('selected');
    }

    // NOM CHAMBRE
    document.getElementById('sum-room-name').textContent = name;

    // IMAGE CHAMBRE
    document.getElementById('summaryRoomImage').src = image;

    // PERSONNES
    let pers = 1;

    if(card){
        const txt = card.innerText;

        if(txt.includes('2 pers')) pers = 2;
        if(txt.includes('3 pers')) pers = 3;
        if(txt.includes('4 pers')) pers = 4;
    }

    state.pers = pers;

    document.getElementById('nb-pers').value = pers;

    calcTotal();
}



function setDefaultDates() {
    const today=new Date(); today.setHours(0,0,0,0);
    const tomorrow=new Date(today); tomorrow.setDate(today.getDate()+1);
    const fmt=d=>d.toISOString().split('T')[0];
    const a=document.getElementById('arrivee');
    const d=document.getElementById('depart');
    if(a){a.value=fmt(today);a.min=fmt(today);}
    if(d){d.value=fmt(tomorrow);d.min=fmt(tomorrow);}
    calcTotal();
}

function calcTotal() {
    const aEl=document.getElementById('arrivee');
    const dEl=document.getElementById('depart');
    const persEl=document.getElementById('nb-pers');
    if(!aEl||!dEl||!persEl) return;
    const a=aEl.value, d=dEl.value, pers=+persEl.value;
    state.arrivee=a; state.depart=d; state.pers=pers;
    const aDate=new Date(a), dDate=new Date(d);
    state.nights=(dDate-aDate)/86400000;
    if(state.nights<=0||isNaN(state.nights)) state.nights=0;
    document.getElementById('sum-arrivee').textContent=a?fmtDate(a):'—';
    document.getElementById('sum-depart').textContent=d?fmtDate(d):'—';
    document.getElementById('sum-pers').textContent=pers+' pers.';
    let total=state.roomPrice*state.nights;
    const opts={
        dejeuner:document.getElementById('cb-dejeuner')?.checked||false,
        clim:document.getElementById('cb-clim')?.checked||false,
        parking:document.getElementById('cb-parking')?.checked||false,
        navette:document.getElementById('cb-navette')?.checked||false,
    };
    state.opts=opts;
    const showRow=(rowId,valId,show,val)=>{
        const r=document.getElementById(rowId);
        if(r) r.style.display=show?'':'none';
        if(valId){const v=document.getElementById(valId);if(v)v.textContent=val;}
    };
    if(opts.dejeuner&&state.nights>0){const c=500*pers*state.nights;total+=c;showRow('row-dejeuner','sum-dejeuner',true,c.toLocaleString()+' DA');}
    else showRow('row-dejeuner',null,false,'');
    if(opts.clim&&state.nights>0){const c=300*state.nights;total+=c;showRow('row-clim','sum-clim',true,c.toLocaleString()+' DA');}
    else showRow('row-clim',null,false,'');
    if(opts.parking&&state.nights>0){const c=200*state.nights;total+=c;showRow('row-parking','sum-parking',true,c.toLocaleString()+' DA');}
    else showRow('row-parking',null,false,'');
    if(opts.navette){total+=1200;showRow('row-navette',null,true,'');}
    else showRow('row-navette',null,false,'');
    document.getElementById('sum-total').textContent=state.nights>0?total.toLocaleString()+' DA':'—';
    document.getElementById('sum-nights').textContent=state.nights>0?state.nights+' nuit(s)':'';
}

function fmtDate(s){
    if(!s)return'—';
    return new Date(s).toLocaleDateString('fr-FR',{day:'2-digit',month:'short',year:'numeric'});
}

function toggleOption(cardId,cbId){
    const cb=document.getElementById(cbId);
    if(cb) document.getElementById(cardId)?.classList.toggle('selected',cb.checked);
}

function selectPay(mode){
    state.payMode=mode;
    document.getElementById('pay-hotel')?.classList.toggle('selected',mode==='hotel');
    document.getElementById('pay-online')?.classList.toggle('selected',mode==='online');
}

function goStep(n){
    if(n>state.step&&!validateStep(state.step))return;
    state.step=n;
    document.querySelectorAll('.step-panel').forEach(p=>p.classList.remove('active'));
    document.getElementById('panel-'+n)?.classList.add('active');
    updateStepBar(n);
    if(n===4) fillRecap();
    window.scrollTo({top:0,behavior:'smooth'});
}

function updateStepBar(n){
    [1,2,3,4].forEach(i=>{
        const el=document.getElementById('si-'+i);
        if(!el) return;
        el.classList.remove('active','done');
        if(i<n){el.classList.add('done');el.querySelector('.step-dot').textContent='✓';}
        if(i===n){el.classList.add('active');el.querySelector('.step-dot').textContent=i;}
        if(i>n) el.querySelector('.step-dot').textContent=i;
    });
    [1,2,3].forEach(i=>document.getElementById('sc-'+i)?.classList.toggle('done',i<n));
}

function validateStep(s){
    hideAlert('err-'+s);
    if(s===1){
        if(!state.roomId){showAlert('err-1','Veuillez sélectionner une chambre.');return false;}
        return true;
    }
    if(s===2){
        const a=document.getElementById('arrivee').value;
        const d=document.getElementById('depart').value;
        let ok=true;
        if(!a){setFGErr('fg-arrivee',true);ok=false;}else setFGErr('fg-arrivee',false);
        if(!d||new Date(d)<=new Date(a)){setFGErr('fg-depart',true);ok=false;}else setFGErr('fg-depart',false);
        if(!ok) showAlert('err-2','Veuillez renseigner des dates valides.');
        return ok;
    }
    if(s===3){
        const p=document.getElementById('prenom').value.trim();
        const n=document.getElementById('nom').value.trim();
        const e=document.getElementById('email').value.trim();
        const t=document.getElementById('tel').value.trim();
        let ok=true;
        if(!p){setFGErr('fg-prenom',true);ok=false;}else setFGErr('fg-prenom',false);
        if(!n){setFGErr('fg-nom',true);ok=false;}else setFGErr('fg-nom',false);
        if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e)){setFGErr('fg-email',true);ok=false;}else setFGErr('fg-email',false);
        if(t.length<9){setFGErr('fg-tel',true);ok=false;}else setFGErr('fg-tel',false);
        if(!ok) showAlert('err-3','Veuillez remplir tous les champs obligatoires.');
        return ok;
    }
    return true;
}

function setFGErr(id,v){document.getElementById(id)?.classList.toggle('has-error',v);}
function showAlert(id,msg){const a=document.getElementById(id);if(!a)return;a.textContent='⚠ '+msg;a.classList.add('show');}
function hideAlert(id){document.getElementById(id)?.classList.remove('show');}

function fillRecap(){
    const pers=state.pers;
    let total=state.roomPrice*state.nights;
    let optLines='';
    if(state.opts.dejeuner){const c=500*pers*state.nights;total+=c;optLines+=`<div class="recap-row"><span>☕ Petit-déjeuner</span><strong>+${c.toLocaleString()} DA</strong></div>`;}
    if(state.opts.clim){const c=300*state.nights;total+=c;optLines+=`<div class="recap-row"><span>❄️ Climatisation</span><strong>+${c.toLocaleString()} DA</strong></div>`;}
    if(state.opts.parking){const c=200*state.nights;total+=c;optLines+=`<div class="recap-row"><span>🅿️ Parking</span><strong>+${c.toLocaleString()} DA</strong></div>`;}
    if(state.opts.navette){total+=1200;optLines+=`<div class="recap-row"><span>🚌 Navette</span><strong>+1 200 DA</strong></div>`;}
    document.getElementById('recap-content').innerHTML=`
        <div class="recap-row"><span>Chambre</span><strong>${state.roomName}</strong></div>
        <div class="recap-row"><span>Arrivée</span><strong>${fmtDate(state.arrivee)}</strong></div>
        <div class="recap-row"><span>Départ</span><strong>${fmtDate(state.depart)}</strong></div>
        <div class="recap-row"><span>Durée</span><strong>${state.nights} nuit(s)</strong></div>
        <div class="recap-row"><span>Personnes</span><strong>${pers}</strong></div>
        <div class="recap-row"><span>Chambre × ${state.nights}n</span><strong>${(state.roomPrice*state.nights).toLocaleString()} DA</strong></div>
        ${optLines}
        <div class="recap-row" style="font-weight:600;color:var(--blue);border-top:2px solid var(--border);padding-top:10px;margin-top:4px;">
            <span>Total</span><strong style="font-size:16px;">${total.toLocaleString()} DA</strong>
        </div>`;
    document.getElementById('f-total').value=total;
}

function confirmResa(){
    if(!document.getElementById('cgu-resa').checked){
        showAlert('err-4',"Vous devez accepter les conditions de réservation.");return;
    }
    document.getElementById('f-room-id').value   = state.roomId;
    document.getElementById('f-prenom').value    = document.getElementById('prenom').value;
    document.getElementById('f-nom').value       = document.getElementById('nom').value;
    document.getElementById('f-email').value     = document.getElementById('email').value;
    document.getElementById('f-tel').value       = document.getElementById('tel').value;
    document.getElementById('f-nationalite').value = document.getElementById('nationalite').value;
    document.getElementById('f-arrivee').value   = state.arrivee;
    document.getElementById('f-depart').value    = state.depart;
    document.getElementById('f-pers').value      = state.pers;
    document.getElementById('f-heure').value     = document.getElementById('heure-arrivee').value;
    document.getElementById('f-dejeuner').value  = state.opts.dejeuner ? '1' : '';
    document.getElementById('f-clim').value      = state.opts.clim ? '1' : '';
    document.getElementById('f-parking').value   = state.opts.parking ? '1' : '';
    document.getElementById('f-navette').value   = state.opts.navette ? '1' : '';
    document.getElementById('f-paiement').value  = state.payMode;
    document.getElementById('f-demandes').value  = document.getElementById('demandes').value;

    const btn=document.getElementById('btn-confirm');
    btn.disabled=true; btn.textContent='Traitement en cours…';
    document.getElementById('booking-form').submit();
}

setDefaultDates();
</script>
</body>
</html>