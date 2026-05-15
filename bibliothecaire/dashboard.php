<?php
// ============================================================
// bibliothecaire/dashboard.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRoles(['AGENT','RESPONSABLE','ADMINISTRATEUR'], '../index.php');

$user = currentUser();
$pdo  = getPDO();

// KPIs
$stats = $pdo->query('
    SELECT
        (SELECT COUNT(*) FROM pret WHERE statut="ACTIF")       AS prets_actifs,
        (SELECT COUNT(*) FROM pret WHERE statut="EN_RETARD")   AS prets_retard,
        (SELECT COUNT(*) FROM membre WHERE statut="ACTIF")     AS membres_actifs,
        (SELECT COUNT(*) FROM exemplaire WHERE etat="DISPONIBLE") AS dispos,
        (SELECT COUNT(*) FROM reservation WHERE statut="EN_ATTENTE") AS reservations,
        (SELECT SUM(montant) FROM amende WHERE statut="EN_ATTENTE") AS amendes_total
')->fetch();

// Prêts en retard
$prets_retard = $pdo->query('
    SELECT p.*, l.titre,
           CONCAT(m.prenom," ",m.nom) AS membre_nom, m.email AS membre_email,
           DATEDIFF(CURDATE(), p.date_retour_prevu) AS nb_jours_retard
    FROM pret p
    JOIN exemplaire e ON p.id_exemplaire = e.id_exemplaire
    JOIN livre l ON e.isbn = l.isbn
    JOIN membre m ON p.id_membre = m.id_membre
    WHERE p.statut = "EN_RETARD"
    ORDER BY nb_jours_retard DESC
    LIMIT 10
')->fetchAll();

// Retours à faire aujourd'hui
$retours_today = $pdo->query('
    SELECT p.*, l.titre, CONCAT(m.prenom," ",m.nom) AS membre_nom
    FROM pret p
    JOIN exemplaire e ON p.id_exemplaire = e.id_exemplaire
    JOIN livre l ON e.isbn = l.isbn
    JOIN membre m ON p.id_membre = m.id_membre
    WHERE p.date_retour_prevu = CURDATE() AND p.statut = "ACTIF"
')->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Bibliothécaire</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body app-body--staff">

<?php include '../includes/nav_bibliothecaire.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Tableau de <em>bord</em></h1>
            <p class="page-sub">Vue d'ensemble — <?= date('d/m/Y') ?></p>
        </div>
        <a href="gestion_prets.php?action=nouveau" class="btn btn-primary">+ Nouveau prêt</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <!-- KPIs -->
    <div class="stats-grid stats-grid--6">
        <div class="stat-card stat-blue">
            <span class="stat-card-n"><?= $stats['prets_actifs'] ?></span>
            <span class="stat-card-l">Prêts actifs</span>
        </div>
        <div class="stat-card <?= $stats['prets_retard'] > 0 ? 'stat-red' : 'stat-green' ?>">
            <span class="stat-card-n"><?= $stats['prets_retard'] ?></span>
            <span class="stat-card-l">En retard</span>
        </div>
        <div class="stat-card stat-green">
            <span class="stat-card-n"><?= $stats['membres_actifs'] ?></span>
            <span class="stat-card-l">Membres actifs</span>
        </div>
        <div class="stat-card stat-blue">
            <span class="stat-card-n"><?= $stats['dispos'] ?></span>
            <span class="stat-card-l">Exemplaires dispo</span>
        </div>
        <div class="stat-card stat-yellow">
            <span class="stat-card-n"><?= $stats['reservations'] ?></span>
            <span class="stat-card-l">Réservations</span>
        </div>
        <div class="stat-card <?= $stats['amendes_total'] > 0 ? 'stat-red' : 'stat-green' ?>">
            <span class="stat-card-n"><?= number_format($stats['amendes_total'] ?? 0, 2) ?>€</span>
            <span class="stat-card-l">Amendes dues</span>
        </div>
    </div>

    <div class="two-col-grid">
        <!-- Prêts en retard -->
        <section class="section-card">
            <div class="section-head">
                <h2> Prêts en retard</h2>
                <a href="gestion_prets.php?statut=EN_RETARD" class="btn btn-outline btn-sm">Voir tout</a>
            </div>
            <?php if (empty($prets_retard)): ?>
                <div class="empty-state"><span></span><p>Aucun retard !</p></div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Membre</th><th>Titre</th><th>Retard</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($prets_retard as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['membre_nom']) ?></td>
                            <td><?= htmlspecialchars(mb_substr($p['titre'], 0, 25)).(mb_strlen($p['titre'])>25?'…':'') ?></td>
                            <td><span class="badge badge-red"><?= $p['nb_jours_retard'] ?>j</span></td>
                            <td>
                                <a href="gestion_prets.php?action=retour&id=<?= $p['id_pret'] ?>" class="btn btn-sm btn-outline">
                                    Retour
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>

        <!-- Retours du jour -->
        <section class="section-card">
            <div class="section-head">
                <h2> Retours prévus aujourd'hui</h2>
            </div>
            <?php if (empty($retours_today)): ?>
                <div class="empty-state"><span></span><p>Aucun retour prévu aujourd'hui.</p></div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Membre</th><th>Titre</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($retours_today as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['membre_nom']) ?></td>
                            <td><?= htmlspecialchars(mb_substr($p['titre'],0,25)) ?></td>
                            <td>
                                <a href="gestion_prets.php?action=retour&id=<?= $p['id_pret'] ?>" class="btn btn-sm btn-primary">
                                    Valider retour
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Actions rapides -->
    <section class="quick-actions">
        <a href="gestion_prets.php?action=nouveau" class="quick-action-card">
<strong>Nouveau pr?t</strong><p>Enregistrer un emprunt</p>
        </a>
        <a href="gestion_prets.php" class="quick-action-card">
<strong>Tous les pr?ts</strong><p>G?rer les emprunts</p>
        </a>
        <a href="gestion_reservations.php" class="quick-action-card">
<strong>R?servations</strong><p>Valider ou annuler</p>
        </a>
        <a href="gestion_catalogue.php?action=ajouter" class="quick-action-card">
<strong>Ajouter un livre</strong><p>Enrichir le catalogue</p>
        </a>
        <a href="gestion_membres.php" class="quick-action-card">
<strong>G?rer membres</strong><p>Inscrire / modifier</p>
        </a>
    </section>
</main>

<script src="../assets/app.js"></script>
</body>
</html>

