<?php
$user = currentUser();
$current = basename($_SERVER['PHP_SELF']);
?>
<nav class="app-nav">
    <div class="nav-brand">
        <span class="logo-text">BiblioSys</span>
    </div>
    <ul class="nav-links">
        <li><a href="dashboard.php"   class="<?= $current==='dashboard.php'?'active':'' ?>"> Accueil</a></li>
        <li><a href="catalogue.php"   class="<?= $current==='catalogue.php'?'active':'' ?>"> Catalogue</a></li>
        <li><a href="mes_emprunts.php"class="<?= $current==='mes_emprunts.php'?'active':'' ?>"> Mes emprunts</a></li>
        <li><a href="reservations.php"class="<?= $current==='reservations.php'?'active':'' ?>"> Réservations</a></li>
    </ul>
    <div class="nav-user">
        <span class="nav-user-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></span>
        <a href="../auth/logout.php" class="btn btn-outline btn-sm">Déconnexion</a>
    </div>
</nav>

