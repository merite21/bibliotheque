<?php
$user = currentUser();
$current = basename($_SERVER['PHP_SELF']);
?>
<nav class="app-nav app-nav--staff">
    <div class="nav-brand">
        <span class="logo-text">BiblioSys <em>Staff</em></span>
    </div>
    <ul class="nav-links">
        <li><a href="dashboard.php" class="<?= $current==='dashboard.php'?'active':'' ?>">Tableau de bord</a></li>
        <li><a href="gestion_prets.php" class="<?= $current==='gestion_prets.php'?'active':'' ?>">Pr?ts & Retours</a></li>
        <li><a href="gestion_reservations.php" class="<?= $current==='gestion_reservations.php'?'active':'' ?>">R?servations</a></li>
        <li><a href="gestion_catalogue.php" class="<?= $current==='gestion_catalogue.php'?'active':'' ?>">Catalogue</a></li>
        <li><a href="gestion_membres.php" class="<?= $current==='gestion_membres.php'?'active':'' ?>">Membres</a></li>
        <?php if (in_array($user['role'], ['RESPONSABLE','ADMINISTRATEUR'])): ?>
        <li><a href="../admin/dashboard.php">Administration</a></li>
        <?php endif; ?>
    </ul>
    <div class="nav-user">
        <span class="nav-badge"><?= htmlspecialchars($user['role']) ?></span>
        <span class="nav-user-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></span>
        <a href="../auth/logout.php" class="btn btn-outline btn-sm">D?connexion</a>
    </div>
</nav>
