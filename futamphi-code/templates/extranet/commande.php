<?php
/** @var array $commande  @var array $lignes  @var array $documents  @var bool $modifiable */
$this->titre = 'Commande n°' . $commande['id_commande'];
$id = $commande['id_commande'];
$retiree = in_array($commande['statut'], ['RETIREE', 'RETOUR_A_VALIDER', 'RETOUR_VALIDE', 'CLOTUREE']);
$rendue = in_array($commande['statut'], ['RETOUR_VALIDE', 'CLOTUREE']);
?>
<p><a href="index.php">&larr; Mes commandes</a></p>
<h1>Commande n°<?= $id ?> <?= $this->statut($commande['statut']) ?></h1>
<p class="infos">
    <?= $this->e($commande['activite']) ?><br>
    Retrait le <?= $this->date($commande['date_retrait']) ?> &middot; retour le <?= $this->date($commande['date_retour']) ?>
</p>
<?php if ($commande['en_retard']): ?>
    <p class="erreur">La date de retour est dépassée : rapporte les caisses au bar.</p>
<?php endif; ?>

<table>
    <tr>
        <th>Boisson</th><th>Demandées</th><th>Confirmées</th>
        <?php if ($retiree): ?><th>Retirées</th><?php endif; ?>
        <?php if ($rendue): ?><th>Rendues complètes</th><th>Rendues ouvertes</th><?php endif; ?>
    </tr>
    <?php foreach ($lignes as $l): ?>
        <tr>
            <td><?= $this->e($l['libelle']) ?></td>
            <td><?= $l['qte_demandee'] ?></td>
            <td><?= $l['qte_confirmee'] ?? '-' ?></td>
            <?php if ($retiree): ?><td><?= $l['qte_retiree'] ?></td><?php endif; ?>
            <?php if ($rendue): ?><td><?= $l['qte_rendue_complete'] ?></td><td><?= $l['qte_rendue_ouverte'] ?></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table>

<?php if ($retiree): ?>
    <p>Caution payée : <?= $this->euros($commande['caution']) ?>
        <?php if ($rendue): ?> &middot; remboursé : <strong><?= $this->euros($commande['rembourse']) ?></strong><?php endif; ?>
    </p>
<?php endif; ?>

<?php if ($modifiable): ?>
    <form method="post" action="index.php?action=annuler" class="actions">
        <?= $this->jeton() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <a class="bouton" href="index.php?action=formulaire&id=<?= $id ?>">Modifier</a>
        <button type="submit" class="secondaire" onclick="return confirm('Annuler cette commande ?')">Annuler la commande</button>
    </form>
    <p class="discret">Possible tant que le bar n'a pas commencé la préparation.</p>
<?php endif; ?>

<?php if ($documents !== []): ?>
    <h2>Documents</h2>
    <ul>
        <?php foreach ($documents as $d): ?>
            <li><a href="index.php?action=telecharger&id=<?= $d['id_document'] ?>" target="_blank"><?= $this->e($d['titre']) ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
