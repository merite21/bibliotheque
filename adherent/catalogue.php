<?php
// ============================================================
// adherent/catalogue.php — Catalogue & réservation
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRole('adherent', '../index.php');

$user = currentUser();
$pdo  = getPDO();

// Action réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserver'])) {
    $isbn = $_POST['isbn'] ?? '';
    // Vérifier pas déjà réservé
    $stmt = $pdo->prepare('SELECT id_reservation FROM reservation WHERE id_membre=? AND isbn=? AND statut="EN_ATTENTE"');
    $stmt->execute([$user['id'], $isbn]);
    if ($stmt->fetch()) {
        flashSet('error', 'Vous avez déjà une réservation en attente pour ce livre.');
    } else {
        $expiration = date('Y-m-d', strtotime('+15 days'));
        $stmt = $pdo->prepare('INSERT INTO reservation (id_membre, isbn, date_expiration) VALUES (?,?,?)');
        $stmt->execute([$user['id'], $isbn, $expiration]);
        flashSet('success', 'Réservation effectuée ! Vous serez notifié quand l\'ouvrage sera disponible.');
    }
    header('Location: catalogue.php');
    exit;
}

// Recherche
$search   = trim($_GET['q']          ?? '');
$cat_id   = (int)($_GET['categorie'] ?? 0);
$dispo    = $_GET['dispo']            ?? '';

$params = [];
$where  = ['1=1'];

if ($search) {
    $where[]  = '(l.titre LIKE ? OR a.nom LIKE ? OR a.prenom LIKE ? OR l.isbn LIKE ?)';
    $s = "%$search%";
    array_push($params, $s, $s, $s, $s);
}
if ($cat_id) {
    $where[]  = 'l.id_categorie = ?';
    $params[] = $cat_id;
}

$sql = '
    SELECT l.isbn, l.titre, l.editeur, l.annee_publication,
           c.libelle AS categorie,
           GROUP_CONCAT(DISTINCT CONCAT(a.prenom," ",a.nom) SEPARATOR ", ") AS auteurs,
           COUNT(DISTINCT e.id_exemplaire) AS total_exemplaires,
           SUM(e.etat = "DISPONIBLE") AS exemplaires_dispo
    FROM livre l
    JOIN categorie c ON l.id_categorie = c.id_categorie
    LEFT JOIN livre_auteur la ON l.isbn = la.isbn
    LEFT JOIN auteur a ON la.id_auteur = a.id_auteur
    LEFT JOIN exemplaire e ON l.isbn = e.isbn
    WHERE ' . implode(' AND ', $where) . '
    GROUP BY l.isbn
';

if ($dispo === '1') {
    $sql = "SELECT * FROM ($sql) AS sub WHERE exemplaires_dispo > 0";
}

$sql .= ' ORDER BY titre';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$livres = $stmt->fetchAll();

// Catégories pour filtre
$categories = $pdo->query('SELECT * FROM categorie ORDER BY libelle')->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Catalogue</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body">

<?php include '../includes/nav_adherent.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Catalogue <em>des ouvrages</em></h1>
            <p class="page-sub"><?= count($livres) ?> ouvrage(s) trouvé(s)</p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <!-- Barre de recherche -->
    <form method="GET" class="search-bar">
        <input type="text" name="q" placeholder="Titre, auteur, ISBN..." value="<?= htmlspecialchars($search) ?>">
        <select name="categorie">
            <option value="">Toutes catégories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id_categorie'] ?>" <?= $cat_id == $cat['id_categorie'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label class="checkbox-inline">
            <input type="checkbox" name="dispo" value="1" <?= $dispo ? 'checked' : '' ?>>
            Disponibles uniquement
        </label>
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <a href="catalogue.php" class="btn btn-outline">Réinitialiser</a>
    </form>

    <!-- Grille des livres -->
    <div class="books-grid">
        <?php foreach ($livres as $livre): ?>
        <div class="book-card">
            <div class="book-cover">
                <span class="book-cat-badge"><?= htmlspecialchars($livre['categorie']) ?></span>
                <div class="book-cover-placeholder">
                    <?= strtoupper(mb_substr($livre['titre'], 0, 2)) ?>
                </div>
            </div>
            <div class="book-info">
                <h3 class="book-title"><?= htmlspecialchars($livre['titre']) ?></h3>
                <p class="book-author"><?= htmlspecialchars($livre['auteurs'] ?? 'Auteur inconnu') ?></p>
                <p class="book-meta"><?= htmlspecialchars($livre['editeur'] ?? '') ?> · <?= $livre['annee_publication'] ?></p>
                <div class="book-availability">
                    <?php if ($livre['exemplaires_dispo'] > 0): ?>
                        <span class="badge badge-green"> <?= $livre['exemplaires_dispo'] ?> disponible(s)</span>
                    <?php else: ?>
                        <span class="badge badge-red">✗ Indisponible</span>
                    <?php endif; ?>
                    <span class="text-muted"><?= $livre['total_exemplaires'] ?> ex. au total</span>
                </div>
                <div class="book-actions">
                    <?php if ($livre['exemplaires_dispo'] == 0): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="isbn" value="<?= htmlspecialchars($livre['isbn']) ?>">
                            <button type="submit" name="reserver" class="btn btn-outline btn-sm"> Réserver</button>
                        </form>
                    <?php else: ?>
                        <span class="btn btn-ghost btn-sm">Demandez en caisse</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($livres)): ?>
            <div class="empty-state" style="grid-column:1/-1;">
                <p>Aucun ouvrage ne correspond à votre recherche.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script src="../assets/app.js"></script>
</body>
</html>

