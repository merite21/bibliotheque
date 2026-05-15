<?php
// ============================================================
// bibliothecaire/gestion_reservations.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRoles(['AGENT','RESPONSABLE','ADMINISTRATEUR'], '../index.php');

$user = currentUser();
$pdo  = getPDO();

$action = $_GET['action'] ?? 'liste';

if ($action === 'confirmer' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare('UPDATE reservation SET statut="CONFIRMEE" WHERE id_reservation=? AND statut="EN_ATTENTE"');
    $stmt->execute([$id]);
    flashSet($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'R?servation confirm?e.' : 'R?servation introuvable ou d?j? trait?e.');
    header('Location: gestion_reservations.php');
    exit;
}

if ($action === 'annuler' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare('UPDATE reservation SET statut="ANNULEE" WHERE id_reservation=? AND statut="EN_ATTENTE"');
    $stmt->execute([$id]);
    flashSet($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'R?servation annul?e.' : 'R?servation introuvable ou d?j? trait?e.');
    header('Location: gestion_reservations.php');
    exit;
}

$filtre_statut = $_GET['statut'] ?? '';
$sql = '
    SELECT r.*, l.titre, l.isbn,
           CONCAT(m.prenom," ",m.nom) AS membre_nom, m.email AS membre_email,
           c.libelle AS categorie,
           SUM(e.etat="DISPONIBLE") AS dispo_maintenant
    FROM reservation r
    JOIN livre l ON r.isbn = l.isbn
    JOIN membre m ON r.id_membre = m.id_membre
    JOIN categorie c ON l.id_categorie = c.id_categorie
    LEFT JOIN exemplaire e ON l.isbn = e.isbn
    WHERE 1=1
';
$params = [];
if ($filtre_statut) {
    $sql .= ' AND r.statut=?';
    $params[] = $filtre_statut;
}
$sql .= ' GROUP BY r.id_reservation ORDER BY r.date_demande DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys ? R?servations</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body app-body--staff">

<?php include '../includes/nav_bibliothecaire.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Gestion des <em>r?servations</em></h1>
            <p class="page-sub"><?= count($reservations) ?> r?servation(s)</p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <div class="filter-tabs">
        <?php
        $filtres = ['' => 'Toutes', 'EN_ATTENTE' => 'En attente', 'CONFIRMEE' => 'Confirm?es', 'ANNULEE' => 'Annul?es', 'EXPIREE' => 'Expir?es'];
        foreach ($filtres as $val => $label):
        ?>
            <a href="?statut=<?= $val ?>" class="filter-tab <?= $filtre_statut === $val ? 'active' : '' ?>"><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
    </div>

    <section class="section-card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Membre</th>
                        <th>Livre</th>
                        <th>Cat?gorie</th>
                        <th>Demand?e le</th>
                        <th>Expire le</th>
                        <th>Disponibilit?</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                    <tr><td colspan="8" class="text-center text-muted">Aucune r?servation.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($r['membre_nom']) ?></strong>
                            <small class="text-muted d-block"><?= htmlspecialchars($r['membre_email']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['titre']) ?></td>
                        <td><span class="badge badge-blue"><?= htmlspecialchars($r['categorie']) ?></span></td>
                        <td><?= date('d/m/Y', strtotime($r['date_demande'])) ?></td>
                        <td><?= $r['date_expiration'] ? date('d/m/Y', strtotime($r['date_expiration'])) : '?' ?></td>
                        <td>
                            <?php if ($r['dispo_maintenant'] > 0): ?>
                                <span class="badge badge-green">Disponible</span>
                            <?php else: ?>
                                <span class="badge badge-yellow">En attente</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $sc = ['EN_ATTENTE'=>['yellow','En attente'], 'CONFIRMEE'=>['green','Confirm?e'], 'ANNULEE'=>['gray','Annul?e'], 'EXPIREE'=>['gray','Expir?e']];
                            [$c, $l] = $sc[$r['statut']] ?? ['gray', $r['statut']];
                            echo '<span class="badge badge-'.$c.'">'.htmlspecialchars($l).'</span>';
                            ?>
                        </td>
                        <td>
                            <?php if ($r['statut'] === 'EN_ATTENTE'): ?>
                                <a href="?action=confirmer&id=<?= $r['id_reservation'] ?>" class="btn btn-sm btn-primary">Confirmer</a>
                                <a href="?action=annuler&id=<?= $r['id_reservation'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Annuler cette r?servation ?')">Annuler</a>
                            <?php else: ?>
                                <span class="text-muted">?</span>
                            <?php endif; ?>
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
