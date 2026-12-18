<?php /** @var array $liste  Tableau de commandes, inclus par accueil.php */ ?>
<table>
    <tr><th>N°</th><th>Cercle</th><th>Activité</th><th>Retrait</th><th>Statut</th></tr>
    <?php foreach ($liste as $c): ?>
        <tr>
            <td><a href="index.php?action=commande&id=<?= $c['id_commande'] ?>">n°<?= $c['id_commande'] ?></a></td>
            <td><?= $this->e($c['cercle']) ?></td>
            <td><?= $this->e($c['activite']) ?></td>
            <td><?= $this->date($c['date_retrait']) ?></td>
            <td><?= $this->statut($c['statut']) ?><?= $c['en_retard'] ? ' <span class="statut statut-retard">En retard</span>' : '' ?></td>
        </tr>
    <?php endforeach; ?>
</table>
