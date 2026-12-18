<?php
/** @var ?array $commande  @var array $quantites  @var array $boissons
 *  @var array $creneaux  @var array $retrait  @var array $retour  @var string $aujourdhui */
$this->titre = $commande ? 'Modifier la commande' : 'Nouvelle commande';
?>
<p><a href="index.php">&larr; Mes commandes</a></p>
<h1><?= $this->titre ?></h1>
<form method="post" action="index.php?action=enregistrer" class="carte">
    <?= $this->jeton() ?>
    <?php if ($commande): ?>
        <input type="hidden" name="id" value="<?= $commande['id_commande'] ?>">
    <?php endif; ?>
    <label>Activité
        <input type="text" name="activite" maxlength="150" required placeholder="ex. Soirée de Noël"
               value="<?= $this->e($commande['activite'] ?? '') ?>">
    </label>
    <p class="discret">Le bar est ouvert de 16h à 3h du matin, fermé le dimanche. Choisis un créneau de 30 minutes.</p>
    <?php foreach (['retrait' => $retrait, 'retour' => $retour] as $quoi => $valeur): ?>
        <div class="cote-a-cote">
            <label><?= ucfirst($quoi) ?> : jour d'ouverture
                <input type="date" name="jour_<?= $quoi ?>" min="<?= $aujourdhui ?>" required value="<?= $valeur['date'] ?>">
            </label>
            <label>Heure
                <select name="heure_<?= $quoi ?>" required>
                    <option value="">--</option>
                    <?php foreach ($creneaux as $creneau): ?>
                        <option value="<?= $creneau ?>" <?= $creneau === $valeur['heure'] ? 'selected' : '' ?>>
                            <?= $creneau ?><?= $creneau < '16:00' ? ' (dans la nuit)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
    <?php endforeach; ?>

    <h2>Caisses</h2>
    <p class="discret">Une caution égale au prix des caisses est payée au retrait. Les caisses rendues complètes sont remboursées.</p>
    <table>
        <tr><th>Boisson</th><th>Prix / caisse</th><th>Caisses</th></tr>
        <?php foreach ($boissons as $b): ?>
            <tr>
                <td><?= $this->e($b['libelle']) ?> <small class="discret"><?= $b['unites_par_caisse'] ?> par caisse</small></td>
                <td><?= $this->euros($b['prix_caisse']) ?></td>
                <td><input type="number" name="qte[<?= $b['id_boisson'] ?>]" min="0" max="50"
                           value="<?= $quantites[$b['id_boisson']] ?? 0 ?>"></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <button type="submit"><?= $commande ? 'Enregistrer les modifications' : 'Envoyer la commande' ?></button>
</form>
