# 🎯 **CODE COMPLET - COPIEZ-COLLEZ DIRECTEMENT**

**Fichier : `inscription.php`**

```php
<?php
// ========================================
// CONFIGURATION BASE DE DONNÉES
// ========================================
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';  // MODIFIEZ si vous avez un mot de passe
$DB_NAME = 'hotel_etoile';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8", $DB_USER, $DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ ERREUR CONNEXION BDD : " . $e->getMessage() . "<br>Créez la base avec ce SQL : <pre>" . file_get_contents('create_table.sql') . "</pre>");
}

$success = false;
$user_data = [];
$error = '';

if ($_POST) {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $date_naissance = $_POST['date_naissance'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $ville = $_POST['ville'] ?? '';
    $password = $_POST['password'] ?? '';
    $type_client = $_POST['client_type'] ?? 'particulier';

    // VALIDATION
    $errors = [];
    if (strlen($prenom) < 2) $errors[] = "Prénom trop court (min 2 caractères)";
    if (strlen($nom) < 2) $errors[] = "Nom trop court (min 2 caractères)";
    if (empty($date_naissance)) $errors[] = "Date de naissance requise";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    if (strlen($telephone) < 9) $errors[] = "Téléphone invalide (min 9 chiffres)";
    if (strlen($password) < 6) $errors[] = "Mot de passe trop court (min 6 caractères)";

    if (empty($errors)) {
        // VÉRIFIER EMAIL UNIQUE
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Cet email est déjà utilisé";
        }
    }

    if (empty($errors)) {
        // HACHAGE MOT DE PASSE + SAUVEGARDE
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (prenom, nom, date_naissance, email, telephone, ville, mot_de_passe, type_client) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$prenom, $nom, $date_naissance, $email, $telephone, $ville, $hash, $type_client])) {
            $success = true;
            $user_data = compact('prenom', 'nom', 'email');
        } else {
            $error = "❌ Erreur lors de la sauvegarde";
        }
    } else {
        $error = implode('<br>', $errors);
        $user_data = compact('prenom', 'nom', 'date_naissance', 'email', 'telephone', 'ville');
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hôtel Étoile — Inscription</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold: #c9a227;
            --gold-light: #f5e9c4;
            --gold-dark: #9b7a10;
            --blue: #1a3a5c;
            --blue-mid: #2a5a8c;
            --blue-light: #e8f0f8;
            --cream: #faf8f3;
            --white: #ffffff;
            --text: #1a1a1a;
            --text-mid: #4a4a4a;
            --text-muted: #888;
            --border: #e8e2d5;
            --radius: 12px;
            --radius-lg: 20px;
            --error: #c0392b;
            --success: #27ae60;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 5%;
            height: 70px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.06);
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .nav-brand .logo-icon {
            width: 36px;
            height: 36px;
            background: var(--blue);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .nav-brand .logo-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--blue);
        }

        .nav-link {
            color: var(--text-mid);
            text-decoration: none;
            font-weight: 400;
        }

        .nav-link:hover {
            color: var(--blue);
        }

        .page-wrapper {
            flex: 1;
            display: flex;
            align-items: stretch;
            padding-top: 70px;
            min-height: 100vh;
        }

        .left-panel {
            width: 42%;
            background: linear-gradient(160deg, #0d2035 0%, #1a3a5c 55%, #1e4d7a 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px 5%;
            color: white;
        }

        .left-panel .bg-pattern {
            position: absolute;
            inset: 0;
            opacity: 0.04;
            background-image: repeating-linear-gradient(45deg, #fff 0, #fff 1px, transparent 0, transparent 50%);
            background-size: 28px 28px;
        }

        .left-content h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.5rem;
            font-weight: 500;
            line-height: 1.15;
            margin-bottom: 1rem;
        }

        .left-content h2 em {
            color: var(--gold);
        }

        .left-content p {
            opacity: 0.8;
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        .right-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 4%;
        }

        .form-box {
            width: 100%;
            max-width: 480px;
        }

        .form-header {
            margin-bottom: 32px;
            text-align: center;
        }

        .form-header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            font-weight: 500;
            color: var(--blue);
            margin-bottom: 8px;
        }

        .alert {
            padding: 16px 20px;
            border-radius: var(--radius);
            margin-bottom: 24px;
            font-weight: 500;
            border-left: 4px solid;
        }

        .alert-success {
            background: rgba(39, 174, 96, 0.1);
            color: var(--success);
            border-color: var(--success);
        }

        .alert-error {
            background: rgba(192, 57, 43, 0.1);
            color: var(--error);
            border-color: var(--error);
        }

        .field-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .field-group {
            margin-bottom: 16px;
        }

        .field-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--blue);
            margin-bottom: 8px;
        }

        .field-required {
            color: var(--gold);
        }

        .field-wrap {
            position: relative;
        }

        .field-wrap .f-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 16px;
            opacity: 0.5;
        }

        .field-wrap input,
        .field-wrap select {
            width: 100%;
            padding: 14px 16px 14px 42px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 15px;
            background: white;
            transition: all 0.3s;
            font-family: inherit;
        }

        .field-wrap input:focus,
        .field-wrap select:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(26, 58, 92, 0.1);
        }

        .btn-primary, .btn-gold {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--blue);
            color: white;
        }

        .btn-primary:hover {
            background: var(--blue-mid);
            transform: translateY(-2px);
        }

        .btn-gold {
            background: var(--gold);
            color: white;
        }

        .btn-gold:hover {
            background: var(--gold-dark);
            transform: translateY(-2px);
        }

        .stats {
            display: flex;
            gap: 30px;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.2);
        }

        .stat-item {
            text-align: center;
        }

        .stat-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            font-weight: 600;
        }

        .stat-label {
            font-size: 12px;
            opacity: 0.7;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        @media (max-width: 900px) {
            .left-panel { display: none; }
            .right-panel { padding: 20px 5%; }
            .field-row { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>
    <!-- NAVBAR -->
    <nav>
        <a class="nav-brand" href="index.html">
            <div class="logo-icon">🏨</div>
            <span class="logo-text">Hôtel Étoile</span>
        </a>
        <a class="nav-link" href="index.html">← Accueil</a>
    </nav>

    <div class="page-wrapper">
        <!-- LEFT PANEL -->
        <div class="left-panel">
            <div class="bg-pattern"></div>
            <div class="left-content">
                <h2>Bienvenue à<br><em>l'Hôtel Étoile</em></h2>
                <p>Créez votre compte et profitez de tarifs préférentiels, réservations prioritaires et suivi de vos séjours.</p>
                
                <div class="stats">
                    <div class="stat-item">
                        <div class="stat-num">24</div>
                        <div class="stat-label">Chambres</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-num">98%</div>
                        <div class="stat-label">Satisfaction</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-num">5★</div>
                        <div class="stat-label">Note</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT PANEL -->
        <div class="right-panel">
            <div class="form-box">
                <?php if ($success): ?>
                    <!-- SUCCÈS -->
                    <div class="alert alert-success">
                        <strong>✅ COMPTE CRÉÉ AVEC SUCCÈS !</strong><br><br>
                        <strong>Bienvenue <?php echo htmlspecialchars($user_data['prenom'] . ' ' . $user_data['nom']); ?> !</strong><br>
                        Email: <strong><?php echo htmlspecialchars($user_data['email']); ?></strong><br><br>
                        <small>Votre compte est actif. Vous pouvez maintenant vous connecter.</small>
                    </div>
                    <a href="login.php" class="btn-gold" style="margin-bottom: 12px;">
                        👤 Se connecter
                    </a>
                    <a href="index.html" class="btn-primary" style="background: #6c757d;">
                        ← Retour accueil
                    </a>

                <?php else: ?>
                    <!-- FORMULAIRE -->
                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-header">
                        <h1>Créer un compte</h1>
                        <p style="color: var(--text-muted);">Inscription rapide et sécurisée</p>
                    </div>

                    <form method="POST" id="formInscription">
                        <!-- ÉTAPE 1: IDENTITÉ -->
                        <div class="field-row">
                            <div class="field-group">
                                <label>Prénom <span class="field-required">*</span></label>
                                <div class="field-wrap">
                                    <span class="f-icon">👤</span>
                                    <input type="text" name="prenom" required 
                                           value="<?php echo htmlspecialchars($user_data['prenom'] ?? ''); ?>"
                                           placeholder="Votre prénom">
                                </div>
                            </div>
                            <div class="field-group">
                                <label>Nom <span class="field-required">*</span></label>
                                <div class="field-wrap">
                                    <span class="f-icon">👤</span>
                                    <input type="text" name="nom" required
                                           value="<?php echo htmlspecialchars($user_data['nom'] ?? ''); ?>"
                                           placeholder="Votre nom de famille">
                                </div>
                            </div>
                        </div>

                        <div class="field-row">
                            <div class="field-group">
                                <label>Date de naissance <span class="field-required">*</span></label>
                                <div class="field-wrap">
                                    <span class="f-icon">🎂</span>
                                    <input type="date" name="date_naissance" required
                                           value="<?php echo htmlspecialchars($user_data['date_naissance'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="field-group">
                                <label>Email <span class="field-required">*</span></label>
                                <div class="field-wrap">
                                    <span class="f-icon">✉️</span>
                                    <input type="email" name="email" required
                                           value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>"
                                           placeholder="email@exemple.com">
                                </div>
                            </div>
                        </div>

                        <!-- ÉTAPE 2: CONTACT -->
                        <div class="field-row">
                            <div class="field-group">
                                <label>Téléphone <span class="field-required">*</span></label>
                                <div class="field-wrap">
                                    <span class="f-icon">📞</span>
                                    <input type="tel" name="telephone" required pattern="[0-9]{9,}"
                                           value="<?php echo htmlspecialchars($user_data['telephone'] ?? ''); ?>"
                                           placeholder="0550123456">
                                </div>
                            </div>
                            <div class="field-group">
                                <label>Ville</label>
                                <div class="field-wrap">
                                    <span class="f-icon">📍</span>
                                    <select name="ville">
                                        <option value="">Choisir...</option>
                                        <option value="setif" <?php echo ($user_data['ville'] ?? '') == 'setif' ? 'selected' : ''; ?>>Sétif</option>
                                        <option value="alger" <?php echo ($user_data['ville'] ?? '') == 'alger' ? 'selected' : ''; ?>>Alger</option>
                                        <option value="constantine" <?php echo ($user_data['ville'] ?? '') == 'constantine' ? 'selected' : ''; ?>>Constantine</option>
                                        <option value="oran" <?php echo ($user_data['ville'] ?? '') == 'oran' ? 'selected' : ''; ?>>Oran</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- MOT DE PASSE -->
                        <div class="field-group">
                                                        <label>Mot de passe <span class="field-required">*</span></label>
                            <div class="field-wrap">
                                <span class="f-icon">🔒</span>
                                <input type="password" name="password" required minlength="6"
                                       placeholder="Minimum 6 caractères">
                            </div>
                        </div>

                        <!-- TYPE CLIENT -->
                        <div class="field-group">
                            <label>Type de client</label>
                            <div class="field-wrap">
                                <span class="f-icon">🏷</span>
                                <select name="client_type">
                                    <option value="particulier" selected>Particulier</option>
                                    <option value="professionnel">Professionnel / Affaires</option>
                                    <option value="groupe">Groupe / Famille</option>
                                </select>
                            </div>
                        </div>

                        <!-- BOUTON SUBMIT -->
                        <button type="submit" class="btn-gold">
                            ✅ Créer mon compte
                        </button>

                        <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border);">
                            <p style="font-size: 13px; color: var(--text-muted);">
                                Déjà membre ? <a href="login.php" style="color: var(--blue); font-weight: 500;">Se connecter</a>
                            </p>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- SCRIPT VALIDATION -->
    <script>
        document.getElementById('formInscription').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const phone = document.querySelector('input[name="telephone"]').value.replace(/\D/g, '');
            
            if (password.length < 6) {
                e.preventDefault();
                alert('❌ Mot de passe trop court (minimum 6 caractères)');
                return false;
            }
            
            if (phone.length < 9) {
                e.preventDefault();
                alert('❌ Numéro de téléphone invalide (minimum 9 chiffres)');
                return false;
            }
            
            // Désactiver bouton
            const btn = e.target.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '⏳ Création du compte...';
        });

        // Auto-format téléphone
        document.querySelector('input[name="telephone"]').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) value = value.slice(0, 10);
            e.target.value = value;
        });
    </script>
</body>
</html>