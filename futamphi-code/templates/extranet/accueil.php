<?php
/** @var array $commandes */
$this->titre = 'Mes commandes';
?>
<h1>Mes commandes</h1>
<p><a class="bouton" href="index.php?action=formulaire">+ Nouvelle commande</a></p>
<?php if ($commandes === []): ?>
    <p class="discret">Aucune commande pour l'instant.</p>
<?php else: ?>
    <table>
        <tr><th>N°</th><th>Activité</th><th>Retrait</th><th>Retour</th><th>Statut</th></tr>
        <?php foreach ($commandes as $c): ?>
            <tr>
                <td><a href="index.php?action=commande&id=<?= $c['id_commande'] ?>">n°<?= $c['id_commande'] ?></a></td>
                <td><?= $this->e($c['activite']) ?></td>
                <td><?= $this->date($c['date_retrait']) ?></td>
                <td><?= $this->date($c['date_retour']) ?></td>
                <td><?= $this->statut($c['statut']) ?><?= $c['en_retard'] ? ' <span class="statut statut-retard">À rendre</span>' : '' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
