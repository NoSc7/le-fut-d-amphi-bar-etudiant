<?php
/** @var string $msgErreur */
$this->titre = 'Erreur';
?>
<div class="carte">
    <h1>Oups</h1>
    <p class="erreur"><?= $this->e($msgErreur) ?></p>
    <p><a href="index.php">Retour à l'accueil</a></p>
</div>
