<?php /** @var string $titre  @var string $contenu  @var ?array $utilisateur  @var ?string $message */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->e($titre) ?> - Espace cercles Fût d'Amphi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="extranet">
<?php if ($utilisateur): ?>
    <header>
        <a class="marque" href="index.php">Fût d'Amphi <small>Espace cercles</small></a>
        <nav>
            <a href="index.php">Mes commandes</a>
            <a href="index.php?action=formulaire">Nouvelle commande</a>
        </nav>
        <form method="post" action="index.php?action=deconnexion" class="compte">
            <?= $this->jeton() ?>
            <?= $this->e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?>
            <small><?= $this->e($utilisateur['cercle']) ?></small>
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
