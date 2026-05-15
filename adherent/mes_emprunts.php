<?php
// ============================================================
// adherent/mes_emprunts.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRole('adherent', '../index.php');

$user = currentUser();
$pdo  = getPDO();

$filtre = $_GET['statut'] ?? 'tous';

$sql = '
    SELECT p.*, l.titre, l.isbn,
           CONCAT(b.prenom," ",b.nom) AS bibliothecaire,
           DATEDIFF(IFNULL(p.date_retour_effectif, CURDATE()), p.date_retour_prevu) AS jours_retard,
           am.montant AS amende_montant, am.statut AS amende_statut
    FROM pret p
    JOIN exemplaire e ON p.id_exemplaire = e.id_exemplaire
    JOIN livre l ON e.isbn = l.isbn
    JOIN bibliothecaire b ON p.id_bibliothecaire = b.id_bibliothecaire
    LEFT JOIN amende am ON am.id_pret = p.id_pret
    WHERE p.id_membre = ?
';
$params = [$user['id']];

if ($filtre !== 'tous') {
    $sql .= ' AND p.statut = ?';
    $params[] = strtoupper($filtre);
}

$sql .= ' ORDER BY p.date_emprunt DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$prets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Mes Emprunts</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body">

<?php include '../includes/nav_adherent.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Mes <em>emprunts</em></h1>
            <p class="page-sub">Historique complet de vos prêts</p>
        </div>
    </div>

    <!-- Filtres -->
    <div class="filter-tabs">
        <?php
        $filtres = ['tous' => 'Tous', 'actif' => 'En cours', 'retourne' => 'Retournés', 'en_retard' => 'En retard'];
        foreach ($filtres as $val => $label):
        ?>
            <a href="?statut=<?= $val ?>" class="filter-tab <?= $filtre === $val ? 'active' : '' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="section-card">
        <?php if (empty($prets)): ?>
            <div class="empty-state">
                <p>Aucun emprunt dans cette catégorie.</p>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Emprunté le</th>
                        <th>Retour prévu</th>
                        <th>Retour effectif</th>
                        <th>Statut</th>
                        <th>Amende</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prets as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['titre']) ?></strong></td>
                        <td><?= date('d/m/Y', strtotime($p['date_emprunt'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($p['date_retour_prevu'])) ?></td>
                        <td><?= $p['date_retour_effectif'] ? date('d/m/Y', strtotime($p['date_retour_effectif'])) : '—' ?></td>
                        <td>
                            <?php
                            $badges = [
                                'ACTIF'      => ['green','En cours'],
                                'RETOURNE'   => ['blue','Retourné'],
                                'EN_RETARD'  => ['red','En retard'],
                                'PERDU'      => ['red','Perdu'],
                            ];
                            [$color, $label] = $badges[$p['statut']] ?? ['gray', $p['statut']];
                            ?>
                            <span class="badge badge-<?= $color ?>"><?= $label ?></span>
                        </td>
                        <td>
                            <?php if ($p['amende_montant']): ?>
                                <span class="badge badge-<?= $p['amende_statut'] === 'EN_ATTENTE' ? 'red' : 'green' ?>">
                                    <?= number_format($p['amende_montant'], 2) ?>€
                                </span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</main>

<script src="../assets/app.js"></script>
</body>
</html>

