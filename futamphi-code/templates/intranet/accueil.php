<?php
/** @var array $aFaire  @var array $toutes */
$this->titre = 'Accueil';
?>
<h1>À faire</h1>
<?php if ($aFaire === []): ?>
    <p class="discret">Rien à faire pour le moment.</p>
<?php else: ?>
    <?php $liste = $aFaire; require __DIR__ . '/_liste.php'; ?>
<?php endif; ?>

<h2>Toutes les commandes</h2>
<?php if ($toutes === []): ?>
    <p class="discret">Aucune commande.</p>
<?php else: ?>
    <?php $liste = $toutes; require __DIR__ . '/_liste.php'; ?>
<?php endif; ?>
