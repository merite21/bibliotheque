<?php
// ============================================================
// adherent/dashboard.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRole('adherent', '../index.php');

$user = currentUser();
$pdo  = getPDO();

// Stats adhérent
$stmt = $pdo->prepare('SELECT COUNT(*) FROM pret WHERE id_membre = ? AND statut = "ACTIF"');
$stmt->execute([$user['id']]);
$prets_actifs = $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM pret WHERE id_membre = ? AND statut = "EN_RETARD"');
$stmt->execute([$user['id']]);
$prets_retard = $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM reservation WHERE id_membre = ? AND statut = "EN_ATTENTE"');
$stmt->execute([$user['id']]);
$reservations = $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT SUM(montant) FROM amende WHERE id_membre = ? AND statut = "EN_ATTENTE"');
$stmt->execute([$user['id']]);
$amendes_dues = $stmt->fetchColumn() ?? 0;

// Prêts en cours
$stmt = $pdo->prepare('
    SELECT p.*, l.titre, l.isbn, e.code_barres,
           DATEDIFF(p.date_retour_prevu, CURDATE()) AS jours_restants
    FROM pret p
    JOIN exemplaire e ON p.id_exemplaire = e.id_exemplaire
    JOIN livre l ON e.isbn = l.isbn
    WHERE p.id_membre = ? AND p.statut IN ("ACTIF","EN_RETARD")
    ORDER BY p.date_retour_prevu ASC
');
$stmt->execute([$user['id']]);
$prets_cours = $stmt->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Mon Espace</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body">

<?php include '../includes/nav_adherent.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Bonjour, <em><?= htmlspecialchars($user['prenom']) ?></em> </h1>
            <p class="page-sub">Voici un résumé de votre activité.</p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <!-- Statistiques -->
    <div class="stats-grid">
        <div class="stat-card stat-blue">
            <span class="stat-card-n"><?= $prets_actifs ?></span>
            <span class="stat-card-l">Emprunts en cours</span>
        </div>
        <div class="stat-card <?= $prets_retard > 0 ? 'stat-red' : 'stat-green' ?>">
            <span class="stat-card-n"><?= $prets_retard ?></span>
            <span class="stat-card-l">En retard</span>
        </div>
        <div class="stat-card stat-yellow">
            <span class="stat-card-n"><?= $reservations ?></span>
            <span class="stat-card-l">Réservations</span>
        </div>
        <div class="stat-card <?= $amendes_dues > 0 ? 'stat-red' : 'stat-green' ?>">
            <span class="stat-card-n"><?= number_format($amendes_dues, 2) ?>€</span>
            <span class="stat-card-l">Amendes dues</span>
        </div>
    </div>

    <!-- Prêts en cours -->
    <section class="section-card">
        <div class="section-head">
            <h2>Mes emprunts en cours</h2>
            <a href="mes_emprunts.php" class="btn btn-outline btn-sm">Voir tout</a>
        </div>

        <?php if (empty($prets_cours)): ?>
            <div class="empty-state">
                <p>Aucun emprunt en cours. <a href="catalogue.php">Parcourir le catalogue →</a></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Emprunté le</th>
                            <th>Retour prévu</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prets_cours as $p): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['titre']) ?></strong></td>
                            <td><?= date('d/m/Y', strtotime($p['date_emprunt'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($p['date_retour_prevu'])) ?></td>
                            <td>
                                <?php if ($p['jours_restants'] < 0): ?>
                                    <span class="badge badge-red">Retard <?= abs($p['jours_restants']) ?>j</span>
                                <?php elseif ($p['jours_restants'] <= 3): ?>
                                    <span class="badge badge-yellow">  <?= $p['jours_restants'] ?>j restants</span>
                                <?php else: ?>
                                    <span class="badge badge-green"> <?= $p['jours_restants'] ?>j restants</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Actions rapides -->
    <section class="quick-actions">
        <a href="catalogue.php" class="quick-action-card">
            <strong>Rechercher un livre</strong>
            <p>Parcourir le catalogue complet</p>
        </a>
        <a href="reservations.php" class="quick-action-card">
            <strong>Mes réservations</strong>
            <p>Gérer vos réservations</p>
        </a>
        <a href="mes_emprunts.php" class="quick-action-card">
            <strong>Historique</strong>
            <p>Tous mes emprunts passés</p>
        </a>
    </section>
</main>

<script src="../assets/app.js"></script>
</body>
</html>


