<?php
/** @var array $boissons  @var bool $inventaire */
$this->titre = 'Stock';
?>
<h1>Stock de caisses</h1>
<p class="discret">Réservées = promises à un cercle mais pas encore retirées.</p>
<form method="post" action="index.php?action=inventaire">
    <?= $this->jeton() ?>
    <table>
        <tr><th>Boisson</th><th>Prix / caisse</th><th>En réserve</th><th>Réservées</th><th>Disponibles</th></tr>
        <?php foreach ($boissons as $b): ?>
            <tr>
                <td><?= $this->e($b['libelle']) ?> <small class="discret"><?= $b['unites_par_caisse'] ?> par caisse</small></td>
                <td><?= $this->euros($b['prix_caisse']) ?></td>
                <td>
                    <?php if ($inventaire): ?>
                        <input type="number" name="stock[<?= $b['id_boisson'] ?>]" min="0" value="<?= $b['stock'] ?>">
                    <?php else: ?>
                        <?= $b['stock'] ?>
                    <?php endif; ?>
                </td>
                <td><?= $b['reserve'] ?></td>
                <td><?= $b['disponible'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php if ($inventaire): ?>
        <button type="submit">Enregistrer l'inventaire</button>
    <?php endif; ?>
</form>
