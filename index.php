<?php
// ============================================================
// index.php — Page d'accueil / connexion
// ============================================================
require_once 'config/db.php';
require_once 'config/session.php';

// Si déjà connecté, rediriger
if (isLoggedIn()) {
    switch ($_SESSION['user_role']) {
        case 'adherent':      header('Location: adherent/dashboard.php');      exit;
        case 'AGENT':
        case 'RESPONSABLE':   header('Location: bibliothecaire/dashboard.php'); exit;
        case 'ADMINISTRATEUR':header('Location: admin/dashboard.php');          exit;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = $_POST['role'] ?? 'adherent';

    if ($email && $password) {
        $pdo = getPDO();

        if ($role === 'adherent') {
            $stmt = $pdo->prepare('SELECT * FROM membre WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['mot_de_passe'])) {
                if ($user['statut'] !== 'ACTIF') {
                    $error = 'Compte suspendu ou expiré. Contactez la bibliothèque.';
                } else {
                    $_SESSION['user_id']     = $user['id_membre'];
                    $_SESSION['user_nom']    = $user['nom'];
                    $_SESSION['user_prenom'] = $user['prenom'];
                    $_SESSION['user_role']   = 'adherent';
                    $_SESSION['user_table']  = 'membre';
                    header('Location: adherent/dashboard.php');
                    exit;
                }
            } else {
                $error = 'Email ou mot de passe incorrect.';
            }
        } else {
            $stmt = $pdo->prepare('SELECT * FROM bibliothecaire WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['mot_de_passe'])) {
                $_SESSION['user_id']     = $user['id_bibliothecaire'];
                $_SESSION['user_nom']    = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'];
                $_SESSION['user_role']   = $user['role'];
                $_SESSION['user_table']  = 'bibliothecaire';

                if ($user['role'] === 'ADMINISTRATEUR') {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: bibliothecaire/dashboard.php');
                }
                exit;
            } else {
                $error = 'Identifiants incorrects.';
            }
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Connexion</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="login-page">

    <div class="login-split">

        <!-- Côté gauche : branding -->
        <div class="login-brand">
            <div class="brand-content">
                <div class="brand-logo">
                    <span class="logo-text">BiblioSys</span>
                </div>
                <h1 class="brand-headline">La bibliothèque<br><em>réinventée.</em></h1>
                <p class="brand-sub">Gérez vos prêts, réservations et catalogues en toute simplicité.</p>
                <div class="brand-stats">
                    <div class="stat"><span class="stat-n">3</span><span class="stat-l">Espaces</span></div>
                    <div class="stat"><span class="stat-n">∞</span><span class="stat-l">Ouvrages</span></div>
                    <div class="stat"><span class="stat-n">0€</span><span class="stat-l">Retards visés</span></div>
                </div>
            </div>
            <div class="brand-deco"></div>
        </div>

        <!-- Côté droit : formulaire -->
        <div class="login-form-side">
            <div class="login-card">
                <h2>Connexion</h2>
                <p class="login-sub">Choisissez votre espace et connectez-vous.</p>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <!-- Sélecteur de rôle -->
                    <div class="role-tabs">
                        <label class="role-tab">
                            <input type="radio" name="role" value="adherent" checked>
                            <span> Adhérent</span>
                        </label>
                        <label class="role-tab">
                            <input type="radio" name="role" value="staff">
                            <span> Personnel</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="email">Adresse email</label>
                        <input type="email" id="email" name="email" placeholder="votre@email.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">
                        Se connecter →
                    </button>
                </form>

                <div class="login-footer">
                    <p>Pas encore adhérent ? <a href="auth/register.php">Créer un compte</a></p>
                </div>

            </div>
        </div>

    </div>

    <script src="assets/app.js"></script>
</body>
</html>

