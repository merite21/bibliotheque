<?php
// ============================================================
// bibliothecaire/gestion_membres.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRoles(['AGENT','RESPONSABLE','ADMINISTRATEUR'], '../index.php');

$user = currentUser();
$pdo  = getPDO();

$action = $_GET['action'] ?? 'liste';
$error  = '';

// ── MODIFIER STATUT ─────────────────────────────────────────
if ($action === 'statut' && isset($_GET['id'], $_GET['s'])) {
    $id = (int)$_GET['id'];
    $s  = in_array($_GET['s'], ['ACTIF','SUSPENDU','EXPIRE']) ? $_GET['s'] : 'ACTIF';
    $pdo->prepare('UPDATE membre SET statut=? WHERE id_membre=?')->execute([$s, $id]);
    flashSet('success', 'Statut mis à jour.');
    header('Location: gestion_membres.php');
    exit;
}

// ── LISTE ────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$sql = '
    SELECT m.*,
           COUNT(DISTINCT p.id_pret) AS total_prets,
           SUM(p.statut="EN_RETARD") AS nb_retards,
           COALESCE(SUM(CASE WHEN a.statut="EN_ATTENTE" THEN a.montant END), 0) AS amendes_dues
    FROM membre m
    LEFT JOIN pret p ON m.id_membre = p.id_membre
    LEFT JOIN amende a ON m.id_membre = a.id_membre
';
$params = [];
if ($search) {
    $sql .= ' WHERE m.nom LIKE ? OR m.prenom LIKE ? OR m.email LIKE ?';
    $s = "%$search%";
    $params = [$s, $s, $s];
}
$sql .= ' GROUP BY m.id_membre ORDER BY m.nom';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$membres = $stmt->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Membres</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body app-body--staff">

<?php include '../includes/nav_bibliothecaire.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Gestion des <em>membres</em></h1>
            <p class="page-sub"><?= count($membres) ?> membre(s)</p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-bar">
        <input type="text" name="q" placeholder="Nom, prénom, email..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <a href="gestion_membres.php" class="btn btn-outline">Tout</a>
    </form>

    <section class="section-card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Membre</th>
                        <th>Email</th>
                        <th>Inscription</th>
                        <th>Expiration</th>
                        <th>Prêts</th>
                        <th>Retards</th>
                        <th>Amendes</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($membres)): ?>
                    <tr><td colspan="9" class="text-center text-muted">Aucun membre.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($membres as $m): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($m['prenom'].' '.$m['nom']) ?></strong></td>
                        <td class="text-muted"><?= htmlspecialchars($m['email']) ?></td>
                        <td><?= date('d/m/Y', strtotime($m['date_inscription'])) ?></td>
                        <td><?= $m['date_expiration'] ? date('d/m/Y', strtotime($m['date_expiration'])) : '—' ?></td>
                        <td class="text-center"><?= $m['total_prets'] ?></td>
                        <td class="text-center">
                            <?php if ($m['nb_retards'] > 0): ?>
                                <span class="badge badge-red"><?= $m['nb_retards'] ?></span>
                            <?php else: ?>
                                <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($m['amendes_dues'] > 0): ?>
                                <span class="badge badge-red"><?= number_format($m['amendes_dues'],2) ?>€</span>
                            <?php else: ?>
                                <span class="text-muted">0€</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $sc = ['ACTIF'=>'green','SUSPENDU'=>'red','EXPIRE'=>'yellow'];
                            echo '<span class="badge badge-'.($sc[$m['statut']]??'gray').'">'.$m['statut'].'</span>';
                            ?>
                        </td>
                        <td>
                            <?php if ($m['statut'] === 'ACTIF'): ?>
                                <a href="?action=statut&id=<?= $m['id_membre'] ?>&s=SUSPENDU"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Suspendre ce membre ?')">Suspendre</a>
                            <?php else: ?>
                                <a href="?action=statut&id=<?= $m['id_membre'] ?>&s=ACTIF"
                                   class="btn btn-sm btn-outline">Activer</a>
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
