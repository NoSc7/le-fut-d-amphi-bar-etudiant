<?php
/** @var string $erreur  @var string $login */
$this->titre = 'Connexion';
?>
<form method="post" action="index.php?action=connexion" class="carte connexion">
    <h1>Fût d'Amphi</h1>
    <p class="discret">Espace des représentants de cercle</p>
    <?php if ($erreur): ?>
        <p class="erreur"><?= $this->e($erreur) ?></p>
    <?php endif; ?>
    <?= $this->jeton() ?>
    <label>Identifiant
        <input type="text" name="login" value="<?= $this->e($login) ?>" placeholder="ex. rep.smertens" required autofocus>
    </label>
    <label>Mot de passe
        <input type="password" name="mot_de_passe" required>
    </label>
    <button type="submit">Se connecter</button>
</form>
