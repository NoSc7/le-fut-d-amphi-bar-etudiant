<?php
/** @var string $titre  @var string $contenu  @var ?array $utilisateur  @var ?string $message */
$departements = ['COMPTOIR' => 'Comptoir', 'RESERVE' => 'Réserve', 'COORDINATION' => 'Coordination'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->e($titre) ?> - Intranet Fût d'Amphi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php if ($utilisateur): ?>
    <header>
        <a class="marque" href="index.php">Fût d'Amphi <small>Intranet</small></a>
        <nav>
            <a href="index.php">Accueil</a>
            <a href="index.php?action=stock">Stock</a>
            <a href="index.php?action=documents">Documents</a>
        </nav>
        <form method="post" action="index.php?action=deconnexion" class="compte">
            <?= $this->jeton() ?>
            <?= $this->e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?>
            <small><?= $departements[$utilisateur['departement']] ?><?= $utilisateur['responsable'] ? ', responsable' : '' ?></small>
            <button type="submit" class="lien">Déconnexion</button>
        </form>
    </header>
<?php endif; ?>
<main>
    <?php if ($message): ?>
        <p class="message"><?= $this->e($message) ?></p>
    <?php endif; ?>
    <?= $contenu ?>
</main>
</body>
</html>
