# BiblioSys

Application de gestion de biblioth?que en PHP/MySQL.

## Encodage

Le projet est en `UTF-8` sans BOM. Si PowerShell affiche des caract?res bizarres, le fichier reste normalement correct dans l'?diteur et dans le navigateur.

## Chronologie

### 1. Consultation du catalogue

- L'adh?rent se connecte et ouvre le catalogue.
- Il peut filtrer, chercher et voir les disponibilit?s.

### 2. R?servation

- Si un livre n'a plus d'exemplaire disponible, l'adh?rent clique sur `R?server`.
- Une ligne est cr??e dans `reservation` avec le statut `EN_ATTENTE`.
- Une date d'expiration est ajout?e pour suivre la validit? de la demande.

### 3. Traitement par le biblioth?caire

- Le biblioth?caire voit les r?servations depuis le tableau de bord et la page `Gestion des r?servations`.
- Il peut `Confirmer` ou `Annuler` une demande.
- Dans l'?tat actuel du code, confirmer une r?servation ne cr?e pas automatiquement un pr?t.

### 4. Emprunt

- Quand l'exemplaire est disponible, le biblioth?caire va dans `Gestion des pr?ts`.
- Il choisit le membre et l'exemplaire puis enregistre le pr?t.
- Le pr?t passe ? `ACTIF` et l'exemplaire passe ? `EMPRUNTE`.

### 5. Retour

- Au retour, le biblioth?caire valide le pr?t.
- L'exemplaire redevient `DISPONIBLE`.
- Si le retour est en retard, une amende peut ?tre cr??e automatiquement.

## R?les

- `Adh?rent`: consulte le catalogue, r?serve, suit ses emprunts.
- `Biblioth?caire`: g?re les pr?ts, retours et r?servations.
- `Administrateur`: supervise les statistiques globales.

## Pages utiles

- `index.php`: connexion.
- `adherent/catalogue.php`: catalogue et r?servation.
- `adherent/reservations.php`: r?servations de l'adh?rent.
- `bibliothecaire/dashboard.php`: tableau de bord du personnel.
- `bibliothecaire/gestion_reservations.php`: traitement des r?servations.
- `bibliothecaire/gestion_prets.php`: cr?ation et retour des pr?ts.
- `admin/dashboard.php`: vue globale.

## Base de donn?es

- Importer `bibliotheque.sql` dans MySQL.
- La base s'appelle `bibliotheque`.
