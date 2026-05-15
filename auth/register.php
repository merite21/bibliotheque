<?php
// ============================================================
// auth/register.php — Inscription d'un nouvel adhérent
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';

if (isLoggedIn()) { header('Location: ../index.php'); exit; }

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom       = trim($_POST['nom']       ?? '');
    $prenom    = trim($_POST['prenom']    ?? '');
    $email     = trim($_POST['email']     ?? '');
    $tel       = trim($_POST['telephone'] ?? '');
    $password  = $_POST['password']       ?? '';
    $password2 = $_POST['password2']      ?? '';

    if (!$nom || !$prenom || !$email || !$password) {
        $error = 'Tous les champs obligatoires doivent être remplis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($password !== $password2) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT id_membre FROM membre WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Cette adresse email est déjà utilisée.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $expiration = date('Y-m-d', strtotime('+1 year'));
            $stmt = $pdo->prepare('
                INSERT INTO membre (nom, prenom, email, mot_de_passe, telephone, date_expiration)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$nom, $prenom, $email, $hash, $tel, $expiration]);
            $success = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Inscription</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="login-page">
<div class="login-split" style="--brand-bg:#1a3a2a;">
    <div class="login-brand">
        <div class="brand-content">
            <div class="brand-logo">
                <span class="logo-text">BiblioSys</span>
            </div>
            <h1 class="brand-headline">Rejoignez<br><em>la communauté.</em></h1>
            <p class="brand-sub">Accédez à des milliers d'ouvrages, gérez vos emprunts, réservez en ligne.</p>
        </div>
        <div class="brand-deco"></div>
    </div>

    <div class="login-form-side">
        <div class="login-card" style="max-width:500px;">
            <a href="../index.php" class="back-link">← Retour à la connexion</a>
            <h2>Créer un compte</h2>
            <p class="login-sub">Inscription gratuite, accès immédiat.</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?>
                    <br><a href="../index.php">→ Se connecter</a>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom *</label>
                        <input type="text" name="prenom" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="tel" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Mot de passe *</label>
                        <input type="password" name="password" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label>Confirmer *</label>
                        <input type="password" name="password2" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Créer mon compte →</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>

