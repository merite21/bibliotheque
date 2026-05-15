<?php
// ============================================================
// bibliothecaire/gestion_catalogue.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRoles(['AGENT','RESPONSABLE','ADMINISTRATEUR'], '../index.php');

$user = currentUser();
$pdo  = getPDO();

$action = $_GET['action'] ?? 'liste';
$error  = '';

// ── AJOUTER UN LIVRE ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_livre'])) {
    $isbn       = trim($_POST['isbn'] ?? '');
    $titre      = trim($_POST['titre'] ?? '');
    $editeur    = trim($_POST['editeur'] ?? '');
    $annee      = (int)$_POST['annee_publication'];
    $id_cat     = (int)$_POST['id_categorie'];
    $resume     = trim($_POST['resume'] ?? '');
    $auteur_nom = trim($_POST['auteur_nom'] ?? '');
    $nb_ex      = max(1, (int)($_POST['nb_exemplaires'] ?? 1));

    if (!$isbn || !$titre || !$id_cat) {
        $error = 'ISBN, titre et catégorie sont obligatoires.';
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO livre (isbn,titre,editeur,annee_publication,id_categorie,resume) VALUES (?,?,?,?,?,?)')
                ->execute([$isbn,$titre,$editeur,$annee,$id_cat,$resume]);

            if ($auteur_nom) {
                $pdo->prepare('INSERT IGNORE INTO auteur (nom) VALUES (?)')->execute([trim($auteur_nom)]);
                $id_auteur = $pdo->lastInsertId() ?: $pdo->query("SELECT id_auteur FROM auteur WHERE nom='".addslashes($auteur_nom)."'")->fetchColumn();
                $pdo->prepare('INSERT INTO livre_auteur (isbn,id_auteur) VALUES (?,?)')->execute([$isbn,$id_auteur]);
            }

            for ($i = 1; $i <= $nb_ex; $i++) {
                $code = 'EX-'.strtoupper(substr(md5($isbn.$i.time()),0,6));
                $pdo->prepare('INSERT INTO exemplaire (isbn,code_barres,etat,localisation) VALUES (?,?,"DISPONIBLE","Non classé")')
                    ->execute([$isbn,$code]);
            }

            $pdo->commit();
            flashSet('success', "Livre \"$titre\" ajouté avec $nb_ex exemplaire(s).");
            header('Location: gestion_catalogue.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Erreur : ' . $e->getMessage();
        }
    }
    $action = 'ajouter';
}

// ── SUPPRIMER UN LIVRE ──────────────────────────────────────
if ($action === 'supprimer' && isset($_GET['isbn'])) {
    $isbn = $_GET['isbn'];
    try {
        $pdo->prepare('DELETE FROM livre WHERE isbn=?')->execute([$isbn]);
        flashSet('success', 'Livre supprimé.');
    } catch (Exception $e) {
        flashSet('error', 'Impossible de supprimer : des prêts ou exemplaires existent.');
    }
    header('Location: gestion_catalogue.php');
    exit;
}

// ── LISTE ────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$sql = '
    SELECT l.isbn, l.titre, l.editeur, l.annee_publication,
           c.libelle AS categorie,
           GROUP_CONCAT(DISTINCT CONCAT(a.prenom," ",a.nom)) AS auteurs,
           COUNT(DISTINCT e.id_exemplaire) AS total_ex,
           SUM(e.etat="DISPONIBLE") AS dispo_ex
    FROM livre l
    JOIN categorie c ON l.id_categorie=c.id_categorie
    LEFT JOIN livre_auteur la ON l.isbn=la.isbn
    LEFT JOIN auteur a ON la.id_auteur=a.id_auteur
    LEFT JOIN exemplaire e ON l.isbn=e.isbn
';
$params = [];
if ($search) {
    $sql .= ' WHERE l.titre LIKE ? OR l.isbn LIKE ?';
    $params = ["%$search%", "%$search%"];
}
$sql .= ' GROUP BY l.isbn ORDER BY l.titre';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$livres = $stmt->fetchAll();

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
<body class="app-body app-body--staff">

<?php include '../includes/nav_bibliothecaire.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Gestion du <em>catalogue</em></h1>
            <p class="page-sub"><?= count($livres) ?> ouvrage(s) dans la base</p>
        </div>
        <a href="?action=ajouter" class="btn btn-primary">+ Ajouter un livre</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($action === 'ajouter'): ?>
    <section class="section-card">
        <h2>Ajouter un nouvel ouvrage</h2>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST" class="form-grid">
            <div class="form-row">
                <div class="form-group">
                    <label>ISBN *</label>
                    <input type="text" name="isbn" placeholder="978-x-xxx-xxxxx-x" required>
                </div>
                <div class="form-group">
                    <label>Catégorie *</label>
                    <select name="id_categorie" required>
                        <option value="">—</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id_categorie'] ?>"><?= htmlspecialchars($cat['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Titre *</label>
                <input type="text" name="titre" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Auteur</label>
                    <input type="text" name="auteur_nom" placeholder="Nom de l'auteur">
                </div>
                <div class="form-group">
                    <label>Éditeur</label>
                    <input type="text" name="editeur">
                </div>
                <div class="form-group">
                    <label>Année</label>
                    <input type="number" name="annee_publication" min="1000" max="2099" value="<?= date('Y') ?>">
                </div>
                <div class="form-group">
                    <label>Nb. exemplaires</label>
                    <input type="number" name="nb_exemplaires" min="1" max="20" value="1">
                </div>
            </div>
            <div class="form-group">
                <label>Résumé</label>
                <textarea name="resume" rows="3"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" name="ajouter_livre" class="btn btn-primary">  Ajouter au catalogue</button>
                <a href="gestion_catalogue.php" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <!-- Recherche -->
    <form method="GET" class="search-bar">
        <input type="text" name="q" placeholder="Rechercher par titre ou ISBN..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <a href="gestion_catalogue.php" class="btn btn-outline">Tout</a>
    </form>

    <section class="section-card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Titre</th><th>Auteur(s)</th><th>Catégorie</th><th>Exemplaires</th><th>Dispo</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($livres)): ?>
                    <tr><td colspan="6" class="text-center text-muted">Aucun ouvrage.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($livres as $l): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($l['titre']) ?></strong>
                            <small class="text-muted d-block"><?= htmlspecialchars($l['isbn']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($l['auteurs'] ?? '—') ?></td>
                        <td><span class="badge badge-blue"><?= htmlspecialchars($l['categorie']) ?></span></td>
                        <td class="text-center"><?= $l['total_ex'] ?></td>
                        <td class="text-center">
                            <span class="badge badge-<?= $l['dispo_ex'] > 0 ? 'green' : 'red' ?>"><?= $l['dispo_ex'] ?></span>
                        </td>
                        <td>
                            <a href="?action=supprimer&isbn=<?= urlencode($l['isbn']) ?>"
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Supprimer ce livre et tous ses exemplaires ?')">
                               Supprimer
                            </a>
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


