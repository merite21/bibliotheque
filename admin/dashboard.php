<?php
// ============================================================
// admin/dashboard.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRole('ADMINISTRATEUR', '../index.php');

$user = currentUser();
$pdo  = getPDO();

// Stats globales
$stats = $pdo->query('
    SELECT
        (SELECT COUNT(*) FROM livre)                             AS nb_livres,
        (SELECT COUNT(*) FROM exemplaire)                        AS nb_exemplaires,
        (SELECT COUNT(*) FROM membre)                            AS nb_membres,
        (SELECT COUNT(*) FROM membre WHERE statut="ACTIF")       AS membres_actifs,
        (SELECT COUNT(*) FROM bibliothecaire)                    AS nb_staff,
        (SELECT COUNT(*) FROM pret)                              AS total_prets,
        (SELECT COUNT(*) FROM pret WHERE statut="ACTIF")         AS prets_actifs,
        (SELECT COUNT(*) FROM pret WHERE statut="EN_RETARD")     AS prets_retard,
        (SELECT COUNT(*) FROM pret WHERE statut="RETOURNE")      AS prets_retournes,
        (SELECT COALESCE(SUM(montant),0) FROM amende WHERE statut="EN_ATTENTE") AS amendes_en_attente,
        (SELECT COALESCE(SUM(montant),0) FROM amende WHERE statut="CONFIRMEE")  AS amendes_percues
')->fetch();

// Top 5 livres les plus emprunt?s
$top_livres = $pdo->query('
    SELECT l.titre, COUNT(p.id_pret) AS nb_prets
    FROM pret p
    JOIN exemplaire e ON p.id_exemplaire=e.id_exemplaire
    JOIN livre l ON e.isbn=l.isbn
    GROUP BY l.isbn
    ORDER BY nb_prets DESC
    LIMIT 5
')->fetchAll();

// ?volution pr?ts par mois (6 derniers mois)
$prets_mois = $pdo->query('
    SELECT DATE_FORMAT(date_emprunt,"%Y-%m") AS mois, COUNT(*) AS nb
    FROM pret
    WHERE date_emprunt >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY mois
    ORDER BY mois
')->fetchAll();

// Staff
$staff = $pdo->query('SELECT * FROM bibliothecaire ORDER BY role, nom')->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys ? Administration</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body app-body--admin">

<nav class="app-nav app-nav--admin">
    <div class="nav-brand">
        <span class="logo-text">BiblioSys <em>Admin</em></span>
    </div>
    <ul class="nav-links">
        <li><a href="dashboard.php" class="active">Tableau de bord</a></li>
        <li><a href="../bibliothecaire/dashboard.php">Espace biblioth?caire</a></li>
        <li><a href="../bibliothecaire/gestion_membres.php">Membres</a></li>
        <li><a href="../bibliothecaire/gestion_catalogue.php">Catalogue</a></li>
        <li><a href="../bibliothecaire/gestion_prets.php">Pr?ts</a></li>
    </ul>
    <div class="nav-user">
        <span class="nav-badge admin-badge">ADMIN</span>
        <span class="nav-user-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></span>
        <a href="../auth/logout.php" class="btn btn-outline btn-sm">D?connexion</a>
    </div>
</nav>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Administration <em>du syst?me</em></h1>
            <p class="page-sub">Vue globale ? <?= date('d/m/Y') ?></p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <!-- KPIs principaux -->
    <div class="stats-grid stats-grid--4">
        <div class="stat-card stat-dark">
            <span class="stat-card-n"><?= $stats['nb_livres'] ?></span>
            <span class="stat-card-l">Titres au catalogue</span>
        </div>
        <div class="stat-card stat-dark">
            <span class="stat-card-n"><?= $stats['nb_exemplaires'] ?></span>
            <span class="stat-card-l">Exemplaires physiques</span>
        </div>
        <div class="stat-card stat-dark">
            <span class="stat-card-n"><?= $stats['membres_actifs'] ?><small>/<?= $stats['nb_membres'] ?></small></span>
            <span class="stat-card-l">Membres actifs</span>
        </div>
        <div class="stat-card stat-dark">
            <span class="stat-card-n"><?= $stats['nb_staff'] ?></span>
            <span class="stat-card-l">Agents biblioth?que</span>
        </div>
    </div>

    <div class="stats-grid stats-grid--4">
        <div class="stat-card stat-blue">
            <span class="stat-card-n"><?= $stats['prets_actifs'] ?></span>
            <span class="stat-card-l">Pr?ts actifs</span>
        </div>
        <div class="stat-card <?= $stats['prets_retard']>0?'stat-red':'stat-green' ?>">
            <span class="stat-card-n"><?= $stats['prets_retard'] ?></span>
            <span class="stat-card-l">En retard</span>
        </div>
        <div class="stat-card stat-yellow">
            <span class="stat-card-n"><?= number_format($stats['amendes_en_attente'],2) ?>?</span>
            <span class="stat-card-l">Amendes en attente</span>
        </div>
        <div class="stat-card stat-green">
            <span class="stat-card-n"><?= number_format($stats['amendes_percues'],2) ?>?</span>
            <span class="stat-card-l">Amendes per?ues</span>
        </div>
    </div>

    <div class="two-col-grid">
        <!-- Top 5 livres -->
        <section class="section-card">
            <h2>Top 5 des ouvrages les plus emprunt?s</h2>
            <?php if (empty($top_livres)): ?>
                <div class="empty-state"><p>Pas encore de donn?es.</p></div>
            <?php else: ?>
            <div class="top-list">
                <?php foreach ($top_livres as $i => $livre): ?>
                <div class="top-item">
                    <span class="top-rank"><?= $i+1 ?></span>
                    <div class="top-info">
                        <strong><?= htmlspecialchars($livre['titre']) ?></strong>
                    </div>
                    <span class="top-val"><?= $livre['nb_prets'] ?> pr?t(s)</span>
                    <div class="top-bar" style="--pct:<?= min(100, ($livre['nb_prets']/max(1,$top_livres[0]['nb_prets']))*100) ?>%"></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

        <!-- Activit? mensuelle -->
        <section class="section-card">
            <h2>Activit? des 6 derniers mois</h2>
            <?php if (empty($prets_mois)): ?>
                <div class="empty-state"><p>Pas encore de donn?es.</p></div>
            <?php else: ?>
            <div class="bar-chart">
                <?php
                $max = max(array_column($prets_mois, 'nb')) ?: 1;
                foreach ($prets_mois as $row):
                    $pct = round(($row['nb']/$max)*100);
                    $label = date('M Y', strtotime($row['mois'].'-01'));
                ?>
                <div class="bar-item">
                    <div class="bar-track">
                        <div class="bar-fill" style="height:<?= $pct ?>%"></div>
                    </div>
                    <span class="bar-val"><?= $row['nb'] ?></span>
                    <span class="bar-label"><?= $label ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Gestion staff -->
    <section class="section-card">
        <div class="section-head">
            <h2>Personnel de la biblioth?que</h2>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Matricule</th><th>Nom</th><th>Email</th><th>R?le</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $s): ?>
                    <tr>
                        <td class="text-muted"><?= htmlspecialchars($s['matricule']) ?></td>
                        <td><strong><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></strong></td>
                        <td class="text-muted"><?= htmlspecialchars($s['email']) ?></td>
                        <td>
                            <?php
                            $rc = ['AGENT'=>'blue','RESPONSABLE'=>'yellow','ADMINISTRATEUR'=>'red'];
                            echo '<span class="badge badge-'.($rc[$s['role']]??'gray').'">'.$s['role'].'</span>';
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script src="../assets/app.js"></script>
</body>
</html>
