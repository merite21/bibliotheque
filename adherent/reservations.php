<?php
// ============================================================
// adherent/reservations.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRole('adherent', '../index.php');

$user = currentUser();
$pdo  = getPDO();

// Annuler une réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler'])) {
    $id = (int)$_POST['id_reservation'];
    $pdo->prepare('UPDATE reservation SET statut="ANNULEE" WHERE id_reservation=? AND id_membre=?')
        ->execute([$id, $user['id']]);
    flashSet('success', 'Réservation annulée.');
    header('Location: reservations.php');
    exit;
}

// Liste des réservations
$stmt = $pdo->prepare('
    SELECT r.*, l.titre, l.isbn,
           c.libelle AS categorie,
           SUM(e.etat="DISPONIBLE") AS dispo_maintenant
    FROM reservation r
    JOIN livre l ON r.isbn = l.isbn
    JOIN categorie c ON l.id_categorie = c.id_categorie
    LEFT JOIN exemplaire e ON l.isbn = e.isbn
    WHERE r.id_membre = ?
    GROUP BY r.id_reservation
    ORDER BY r.date_demande DESC
');
$stmt->execute([$user['id']]);
$reservations = $stmt->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Mes Réservations</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body">

<?php include '../includes/nav_adherent.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Mes <em>réservations</em></h1>
            <p class="page-sub">Suivez l'état de vos demandes</p>
        </div>
        <a href="catalogue.php" class="btn btn-primary"> Parcourir le catalogue</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <section class="section-card">
        <?php if (empty($reservations)): ?>
            <div class="empty-state">
                <p>Aucune réservation. <a href="catalogue.php">Réserver un livre →</a></p>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Catégorie</th>
                        <th>Demandé le</th>
                        <th>Expire le</th>
                        <th>Disponibilité</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['titre']) ?></strong></td>
                        <td><span class="badge badge-blue"><?= htmlspecialchars($r['categorie']) ?></span></td>
                        <td><?= date('d/m/Y', strtotime($r['date_demande'])) ?></td>
                        <td><?= $r['date_expiration'] ? date('d/m/Y', strtotime($r['date_expiration'])) : '—' ?></td>
                        <td>
                            <?php if ($r['dispo_maintenant'] > 0): ?>
                                <span class="badge badge-green"> Disponible !</span>
                            <?php else: ?>
                                <span class="badge badge-yellow">En attente</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $sc = ['EN_ATTENTE'=>['yellow','En attente'],'CONFIRMEE'=>['green','Confirmée'],'ANNULEE'=>['gray','Annulée'],'EXPIREE'=>['gray','Expirée']];
                            [$c,$l] = $sc[$r['statut']] ?? ['gray',$r['statut']];
                            echo "<span class='badge badge-$c'>$l</span>";
                            ?>
                        </td>
                        <td>
                            <?php if ($r['statut'] === 'EN_ATTENTE'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="id_reservation" value="<?= $r['id_reservation'] ?>">
                                    <button type="submit" name="annuler" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Annuler cette réservation ?')">
                                        ✗ Annuler
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top:1rem; padding:1rem; background:var(--cream); border-radius:var(--radius-sm); font-size:.85rem; color:var(--ink-3);">
             <strong>Info :</strong> Quand votre livre sera disponible, rendez-vous en caisse avec votre email pour récupérer votre exemplaire.
        </div>
        <?php endif; ?>
    </section>
</main>

<script src="../assets/app.js"></script>
</body>
</html>

