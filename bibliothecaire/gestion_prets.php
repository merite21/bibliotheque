<?php
// ============================================================
// bibliothecaire/gestion_prets.php
// ============================================================
require_once '../config/db.php';
require_once '../config/session.php';
requireRoles(['AGENT','RESPONSABLE','ADMINISTRATEUR'], '../index.php');

$user = currentUser();
$pdo  = getPDO();

$action = $_GET['action'] ?? 'liste';
$error  = '';
$success= '';

// ── VALIDER UN RETOUR ────────────────────────────────────────
if ($action === 'retour' && isset($_GET['id'])) {
    $id_pret = (int)$_GET['id'];
    $stmt = $pdo->prepare('SELECT p.*, e.id_exemplaire FROM pret p JOIN exemplaire e ON p.id_exemplaire=e.id_exemplaire WHERE p.id_pret=?');
    $stmt->execute([$id_pret]);
    $pret = $stmt->fetch();

    if ($pret && $pret['statut'] !== 'RETOURNE') {
        $today = date('Y-m-d');
        $jours_retard = max(0, (strtotime($today) - strtotime($pret['date_retour_prevu'])) / 86400);

        $pdo->beginTransaction();
        try {
            // Mettre à jour le prêt
            $pdo->prepare('UPDATE pret SET statut="RETOURNE", date_retour_effectif=? WHERE id_pret=?')
                ->execute([$today, $id_pret]);
            // Libérer l'exemplaire
            $pdo->prepare('UPDATE exemplaire SET etat="DISPONIBLE" WHERE id_exemplaire=?')
                ->execute([$pret['id_exemplaire']]);
            // Créer amende si retard
            if ($jours_retard > 0) {
                $montant = $jours_retard * AMENDE_PAR_JOUR;
                $pdo->prepare('INSERT INTO amende (id_pret, id_membre, montant, motif) VALUES (?,?,?,?)')
                    ->execute([$id_pret, $pret['id_membre'], $montant, "Retard de {$jours_retard} jour(s)"]);
            }
            $pdo->commit();
            flashSet('success', 'Retour enregistré.' . ($jours_retard > 0 ? " Amende de " . number_format($jours_retard*AMENDE_PAR_JOUR,2) . "€ créée." : ''));
        } catch (Exception $e) {
            $pdo->rollBack();
            flashSet('error', 'Erreur lors du retour : ' . $e->getMessage());
        }
        header('Location: gestion_prets.php');
        exit;
    }
}

// ── NOUVEAU PRÊT (POST) ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['creer_pret'])) {
    $id_membre      = (int)$_POST['id_membre'];
    $id_exemplaire  = (int)$_POST['id_exemplaire'];
    $duree          = (int)($_POST['duree'] ?? 14);

    // Vérifications
    $stmt = $pdo->prepare('SELECT statut, quota_prets FROM membre WHERE id_membre=?');
    $stmt->execute([$id_membre]);
    $membre = $stmt->fetch();

    $stmt2 = $pdo->prepare('SELECT COUNT(*) FROM pret WHERE id_membre=? AND statut IN ("ACTIF","EN_RETARD")');
    $stmt2->execute([$id_membre]);
    $nb_prets = $stmt2->fetchColumn();

    $stmt3 = $pdo->prepare('SELECT etat FROM exemplaire WHERE id_exemplaire=?');
    $stmt3->execute([$id_exemplaire]);
    $exemplaire = $stmt3->fetch();

    if (!$membre || $membre['statut'] !== 'ACTIF') {
        $error = 'Membre inactif ou introuvable.';
    } elseif ($nb_prets >= $membre['quota_prets']) {
        $error = "Quota de prêts atteint ({$membre['quota_prets']} max).";
    } elseif (!$exemplaire || $exemplaire['etat'] !== 'DISPONIBLE') {
        $error = 'Exemplaire indisponible.';
    } else {
        $date_emprunt = date('Y-m-d');
        $date_retour  = date('Y-m-d', strtotime("+{$duree} days"));
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO pret (id_membre, id_exemplaire, id_bibliothecaire, date_emprunt, date_retour_prevu) VALUES (?,?,?,?,?)')
                ->execute([$id_membre, $id_exemplaire, $user['id'], $date_emprunt, $date_retour]);
            $pdo->prepare('UPDATE exemplaire SET etat="EMPRUNTE" WHERE id_exemplaire=?')
                ->execute([$id_exemplaire]);
            $pdo->commit();
            flashSet('success', 'Prêt enregistré avec succès ! Retour prévu le ' . date('d/m/Y', strtotime($date_retour)));
            header('Location: gestion_prets.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Erreur : ' . $e->getMessage();
        }
    }
    $action = 'nouveau';
}

// ── LISTn DnS PRÊTS ─────────────────────────────────────────
$filtre_statut = $_GET['statut'] ?? '';
$sql = '
    SELECT p.*, l.titre, l.isbn,
           CONCAT(m.prenom," ",m.nom) AS membre_nom, m.email AS membre_email,
           CONCAT(b.prenom," ",b.nom) AS bibliothecaire_nom,
           DATEDIFF(CURDATE(), p.date_retour_prevu) AS jours_retard
    FROM pret p
    JOIN exemplaire e ON p.id_exemplaire = e.id_exemplaire
    JOIN livre l ON e.isbn = l.isbn
    JOIN membre m ON p.id_membre = m.id_membre
    JOIN bibliothecaire b ON p.id_bibliothecaire = b.id_bibliothecaire
    WHERE 1=1
';
$params = [];
if ($filtre_statut) { $sql .= ' AND p.statut=?'; $params[] = $filtre_statut; }
$sql .= ' ORDER BY p.date_emprunt DESC LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$prets = $stmt->fetchAll();

// Pour le formulaire nouveau prêt
$membres     = $pdo->query('SELECT id_membre, nom, prenom, email FROM membre WHERE statut="ACTIF" ORDER BY nom')->fetchAll();
$exemplaires = $pdo->query('
    SELECT e.id_exemplaire, e.code_barres, e.localisation, l.titre
    FROM exemplaire e JOIN livre l ON e.isbn=l.isbn
    WHERE e.etat="DISPONIBLE" ORDER BY l.titre
')->fetchAll();

$flash = flashGet();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioSys — Gestion des prêts</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body class="app-body app-body--staff">

<?php include '../includes/nav_bibliothecaire.php'; ?>

<main class="app-main">
    <div class="page-header">
        <div>
            <h1>Gestion des <em>prêts</em></h1>
            <p class="page-sub">Emprunts, retours et amendes</p>
        </div>
        <a href="?action=nouveau" class="btn btn-primary">+ Nouveau prêt</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($action === 'nouveau'): ?>
    <!-- Formulaire nouveau prêt -->
    <section class="section-card">
        <h2>Enregistrer un nouveau prêt</h2>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST" class="form-grid">
            <div class="form-group">
                <label>Membre *</label>
                <select name="id_membre" required>
                    <option value="">— Sélectionner un membre —</option>
                    <?php foreach ($membres as $m): ?>
                        <option value="<?= $m['id_membre'] ?>"><?= htmlspecialchars($m['prenom'].' '.$m['nom'].' ('.$m['email'].')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Exemplaire disponible *</label>
                <select name="id_exemplaire" required>
                    <option value="">— Sélectionner un exemplaire —</option>
                    <?php foreach ($exemplaires as $ex): ?>
                        <option value="<?= $ex['id_exemplaire'] ?>">
                            <?= htmlspecialchars($ex['titre']) ?> — <?= htmlspecialchars($ex['code_barres']) ?> (<?= htmlspecialchars($ex['localisation']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Durée du prêt (jours) *</label>
                <input type="number" name="duree" value="14" min="1" max="60" required>
            </div>
            <div class="form-actions">
                <button type="submit" name="creer_pret" class="btn btn-primary">  Enregistrer le prêt</button>
                <a href="gestion_prets.php" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <!-- Filtres -->
    <div class="filter-tabs">
        <?php
        $filtres = ['' => 'Tous', 'ACTIF' => 'Actifs', 'EN_RETARD' => 'En retard', 'RETOURNE' => 'Retournés'];
        foreach ($filtres as $val => $label):
        ?>
            <a href="?statut=<?= $val ?>" class="filter-tab <?= $filtre_statut === $val ? 'active' : '' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="section-card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Membre</th>
                        <th>Titre</th>
                        <th>nmprunté le</th>
                        <th>Retour prévu</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prets)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Aucun prêt.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($prets as $p): ?>
                    <tr>
                        <td class="text-muted">#<?= $p['id_pret'] ?></td>
                        <td><?= htmlspecialchars($p['membre_nom']) ?></td>
                        <td><?= htmlspecialchars(mb_substr($p['titre'],0,30)).(mb_strlen($p['titre'])>30?'…':'') ?></td>
                        <td><?= date('d/m/Y', strtotime($p['date_emprunt'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($p['date_retour_prevu'])) ?></td>
                        <td>
                            <?php
                            $badges=['ACTIF'=>['green','Actif'],'RETOURNE'=>['blue','Retourné'],'EN_RETARD'=>['red','En retard'],'PERDU'=>['red','Perdu']];
                            [$c,$l]=$badges[$p['statut']]??['gray',$p['statut']];
                            ?>
                            <span class="badge badge-<?= $c ?>"><?= $l ?>
                                <?php if ($p['jours_retard'] > 0 && $p['statut'] === 'EN_RETARD'): ?>
                                    (<?= $p['jours_retard'] ?>j)
                                <?php endif; ?>
                            </span>
                        </td>
                        <td>
                            <?php if (in_array($p['statut'], ['ACTIF','EN_RETARD'])): ?>
                                <a href="?action=retour&id=<?= $p['id_pret'] ?>"
                                   class="btn btn-sm btn-primary"
                                   onclick="return confirm('Confirmer le retour de ce livre ?')">
                                    Retour
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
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


