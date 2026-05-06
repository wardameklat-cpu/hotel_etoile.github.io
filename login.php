<?php
session_start();

// Si déjà connecté, rediriger selon le rôle
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'hotel_etoile';

$erreur = '';

// ============================================================
// TRAITEMENT POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($login) < 3 || $password === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $pdo = new PDO(
                "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
                $db_user,
                $db_pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );

            // Détection : téléphone ou email
            $isPhone = preg_match('/^[0-9]{9,}$/', preg_replace('/\s+/', '', $login));

            if ($isPhone) {
                $phone = preg_replace('/\s+/', '', $login);
                $stmt  = $pdo->prepare('SELECT * FROM users WHERE telephone = :val LIMIT 1');
                $stmt->execute([':val' => $phone]);
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :val LIMIT 1');
                $stmt->execute([':val' => $login]);
            }

            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['mot_de_passe'])) {

                // ✅ Stocker le rôle réel depuis la colonne 'role'
                $role = $user['role'] ?? 'client';

                $_SESSION['user_id']    = $user['id'];
                $_SESSION['nom']        = ucfirst($user['prenom']) . ' ' . ucwords($user['nom']);
                $_SESSION['prenom']     = ucfirst($user['prenom']);
                $_SESSION['role']       = $role;
                $_SESSION['hotel_user'] = [
                    'id'          => $user['id'],
                    'prenom'      => ucfirst($user['prenom']),
                    'nom'         => ucwords($user['nom']),
                    'email'       => $user['email'],
                    'telephone'   => $user['telephone'],
                    'ville'       => $user['ville'],
                    'type_client' => $user['type_client'],
                ];

                // ✅ Redirection selon le rôle
                if ($role === 'admin') {
                    header('Location: dashboard.php');
                } else {
                    header('Location: index.php');
                }
                exit;

            } else {
                $erreur = 'E-mail / téléphone ou mot de passe incorrect.';
            }

        } catch (PDOException $e) {
            $erreur = 'Erreur de connexion à la base de données. Vérifiez que XAMPP est démarré.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hôtel Étoile — Connexion</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="login.css" />
</head>
<body>

<nav>
    <a class="nav-brand" href="index.php">
        <div class="logo-icon">🏨</div>
        <span class="logo-text">Hôtel Étoile</span>
    </a>
    <div style="display:flex; align-items:center; gap:20px;">
        <a class="nav-link" href="index.php">← Retour à l'accueil</a>
        <a class="btn-nav" href="register.php">S'inscrire</a>
    </div>
</nav>

<div class="page-wrapper">

    <!-- PANNEAU GAUCHE -->
    <div class="left-panel">
        <div class="bg-pattern"></div>
        <div class="glow1"></div>
        <div class="glow2"></div>
        <div class="left-content">
            <div class="left-badge"><span></span> Hôtel Étoile — Béjaia</div>
            <h2>Content de vous<br/>revoir <em>parmi nous</em></h2>
            <p>Connectez-vous pour accéder à vos réservations, profiter de vos avantages membres et gérer votre séjour.</p>
            <div class="hotel-showcase">
                <div class="hotel-img">🏨</div>
                <div class="hotel-info">
                    <div class="hotel-name">Hôtel Étoile</div>
                    <div class="hotel-stars">★★★★★</div>
                    <div class="hotel-tags">
                        <span class="hotel-tag">Bejaia</span>
                        <span class="hotel-tag">Wifi gratuit</span>
                        <span class="hotel-tag">Parking</span>
                    </div>
                </div>
            </div>
            <div class="info-items">
                <div class="info-item"><div class="ii-icon">📋</div><span>Consultez l'historique de vos séjours</span></div>
                <div class="info-item"><div class="ii-icon">⚡</div><span>Réservez vos chambres en quelques clics</span></div>
                <div class="info-item"><div class="ii-icon">🎁</div><span>Accédez aux offres exclusives membres</span></div>
                <div class="info-item"><div class="ii-icon">🔒</div><span>Vos données sont protégées et sécurisées</span></div>
            </div>
        </div>
    </div>

    <!-- PANNEAU DROIT -->
    <div class="right-panel">
        <div class="form-box">

            <div id="login-section">
                <div class="form-header">
                    <h1>Connexion</h1>
                    <p>Pas encore de compte ? <a href="register.php">S'inscrire gratuitement →</a></p>
                </div>

                <div class="tab-bar">
                    <button class="tab-btn active" onclick="switchTab('email-tab', this)" type="button">📧 E-mail</button>
                    <button class="tab-btn" onclick="switchTab('phone-tab', this)" type="button">📱 Téléphone</button>
                </div>

                <?php if ($erreur): ?>
                <div class="alert alert-error">
                    <span>⚠️</span> <span><?= htmlspecialchars($erreur) ?></span>
                </div>
                <?php endif; ?>

                <!-- TAB EMAIL -->
                <div class="tab-content active" id="email-tab">
                    <form method="POST" action="login.php">
                        <input type="hidden" name="tab" value="email" />
                        <div class="field-group">
                            <label>E-mail</label>
                            <div class="field-wrap">
                                <span class="f-icon">✉️</span>
                                <input type="text" name="login" placeholder="vous@email.com"
                                       value="<?= (($_POST['tab'] ?? '') === 'email') ? htmlspecialchars($_POST['login'] ?? '') : '' ?>" />
                            </div>
                        </div>
                        <div class="field-group">
                            <div class="field-row-flex">
                                <label>Mot de passe</label>
                                <button type="button" " style="background:none;border:none;cursor:pointer;font-size:12px;color:var(--blue);">Mot de passe oublié ?</button>
                            </div>
                            <div class="field-wrap">
                                <span class="f-icon">🔒</span>
                                <input type="password" name="password" id="pw-email" placeholder="Votre mot de passe" />
                                <button type="button" class="toggle-pw" onclick="togglePassword('pw-email', this)">👁</button>
                            </div>
                        </div>
                        <div class="remember-row">
                            <input type="checkbox" id="remember" name="remember" checked />
                            <label for="remember">Se souvenir de moi</label>
                        </div>
                        <button type="submit" class="btn-primary">Se connecter →</button>
                    </form>
                </div>

                <!-- TAB TÉLÉPHONE -->
                <div class="tab-content" id="phone-tab">
                    <form method="POST" action="login.php">
                        <input type="hidden" name="tab" value="phone" />
                        <div class="field-group">
                            <label>Numéro de téléphone</label>
                            <div class="field-wrap">
                                <span class="f-icon">📱</span>
                                <input type="tel" name="login" placeholder="0550 00 00 00"
                                       value="<?= (($_POST['tab'] ?? '') === 'phone') ? htmlspecialchars($_POST['login'] ?? '') : '' ?>" />
                            </div>
                        </div>
                        <div class="field-group">
                            <div class="field-row-flex">
                                <label>Mot de passe</label>
                                <button type="button"  style="background:none;border:none;cursor:pointer;font-size:12px;color:var(--blue);">Mot de passe oublié ?</button>
                            </div>
                            <div class="field-wrap">
                                <span class="f-icon">🔒</span>
                                <input type="password" name="password" id="pw-phone" placeholder="Votre mot de passe" />
                                <button type="button" class="toggle-pw" onclick="togglePassword('pw-phone', this)">👁</button>
                            </div>
                        </div>
                        <div class="remember-row">
                            <input type="checkbox" id="remember2" name="remember" checked />
                            <label for="remember2">Se souvenir de moi</label>
                        </div>
                        <button type="submit" class="btn-primary">Se connecter →</button>
                    </form>
                </div>

                <div class="divider">ou</div>
                <a class="btn-outline" href="register.php">✨ Créer un compte gratuitement</a>

                <div class="footer-note">
                    En vous connectant, vous acceptez nos
                    <a href="#">Conditions d'utilisation</a> et notre
                    <a href="#">Politique de confidentialité</a>.
                </div>
            </div>
        

        </div>
    </div>
</div>

<div class="page-footer">© 2026 Hôtel Étoile — Bejaia, Algérie</div>

<script>
    <?php if ($erreur && ($_POST['tab'] ?? '') === 'phone'): ?>
    switchTab('phone-tab', document.querySelectorAll('.tab-btn')[1]);
    <?php endif; ?>

    function switchTab(tabId, btn) {
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById(tabId).classList.add('active');
        btn.classList.add('active');
    }
    function showForgot() {
        document.getElementById('login-section').style.display = 'none';
        document.getElementById('forgot-panel').classList.add('show');
    }
    function hideForgot() {
        document.getElementById('forgot-panel').classList.remove('show');
        document.getElementById('login-section').style.display = 'block';
        document.getElementById('forgot-success').style.display = 'none';
        const input = document.getElementById('forgot-input');
        if (input) { input.value = ''; input.disabled = false; }
        document.getElementById('err-forgot').style.display = 'none';
    }
    function sendReset() {
        const input = document.getElementById('forgot-input');
        if (!input || !input.value.trim()) {
            document.getElementById('err-forgot').style.display = 'block';
            return;
        }
        document.getElementById('err-forgot').style.display = 'none';
        document.getElementById('forgot-success').style.display = 'flex';
        input.disabled = true;
    }
    function togglePassword(id, btn) {
        const input = document.getElementById(id);
        if (!input) return;
        if (input.type === 'password') { input.type = 'text'; btn.textContent = '🙈'; }
        else { input.type = 'password'; btn.textContent = '👁'; }
    }
</script>
</body>
</html>