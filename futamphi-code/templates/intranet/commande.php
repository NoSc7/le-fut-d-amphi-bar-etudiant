<?php
/** @var array $commande  @var array $lignes  @var array $documents  @var array $actions  @var array $disponible */
$this->titre = 'Commande n°' . $commande['id_commande'];
$id = $commande['id_commande'];
$retiree = in_array($commande['statut'], ['RETIREE', 'RETOUR_A_VALIDER', 'RETOUR_VALIDE', 'CLOTUREE']);
$rendue = in_array($commande['statut'], ['RETOUR_A_VALIDER', 'RETOUR_VALIDE', 'CLOTUREE']);
?>
<p><a href="index.php">&larr; Accueil</a></p>
<h1>Commande n°<?= $id ?> <?= $this->statut($commande['statut']) ?></h1>
<p class="infos">
    <strong><?= $this->e($commande['cercle']) ?></strong> (<?= $this->e($commande['rep_prenom'] . ' ' . $commande['rep_nom']) ?>)
    &middot; <?= $this->e($commande['activite']) ?><br>
    Retrait le <?= $this->date($commande['date_retrait']) ?> &middot; retour le <?= $this->date($commande['date_retour']) ?>
    <?php if ($commande['en_retard']): ?><span class="statut statut-retard">En retard</span><?php endif; ?>
</p>

<?php if (in_array('confirmer', $actions)): ?>
    <form method="post" action="index.php?action=traiter" class="carte">
        <h2>Confirmer les quantités</h2>
        <?= $this->jeton() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <table>
            <tr><th>Boisson</th><th>Demandées</th><th>Disponibles</th><th>Confirmées</th></tr>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= $this->e($l['libelle']) ?></td>
                    <td><?= $l['qte_demandee'] ?></td>
                    <td><?= $disponible[$l['id_boisson']] ?></td>
                    <td><input type="number" name="qte[<?= $l['id_boisson'] ?>]" min="0" max="<?= $l['qte_demandee'] ?>"
                               value="<?= min($l['qte_demandee'], max(0, $disponible[$l['id_boisson']])) ?>"></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <button type="submit" name="action" value="confirmer">Confirmer la commande</button>
    </form>

<?php elseif (in_array('retrait', $actions)): ?>
    <form method="post" action="index.php?action=traiter" class="carte">
        <h2>Retrait par le cercle</h2>
        <?= $this->jeton() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <p><button type="submit" name="action" value="bon" formtarget="_blank" class="secondaire">Imprimer le bon de retrait</button></p>
        <table>
            <tr><th>Boisson</th><th>Préparées</th><th>Emportées</th></tr>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= $this->e($l['libelle']) ?></td>
                    <td><?= $l['qte_confirmee'] ?></td>
                    <td><input type="number" name="qte[<?= $l['id_boisson'] ?>]" min="0" max="<?= $l['qte_confirmee'] ?>" value="<?= $l['qte_confirmee'] ?>"></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <button type="submit" name="action" value="retrait">Enregistrer le retrait</button>
        <button type="submit" name="action" value="non_retrait" class="secondaire"
                onclick="return confirm('Le cercle n\'est pas venu chercher sa commande ?')">Le cercle n'est pas venu</button>
    </form>

<?php elseif (in_array('retour', $actions)): ?>
    <form method="post" action="index.php?action=traiter" class="carte">
        <h2>Caisses rapportées</h2>
        <p class="discret">Une caisse ouverte (au moins une boisson manquante) n'est pas remboursée.</p>
        <?= $this->jeton() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <table>
            <tr><th>Boisson</th><th>Retirées</th><th>Complètes</th><th>Ouvertes</th></tr>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= $this->e($l['libelle']) ?></td>
                    <td><?= $l['qte_retiree'] ?></td>
                    <td><input type="number" name="completes[<?= $l['id_boisson'] ?>]" min="0" max="<?= $l['qte_retiree'] ?>" value="<?= $l['qte_retiree'] ?>"></td>
                    <td><input type="number" name="ouvertes[<?= $l['id_boisson'] ?>]" min="0" max="<?= $l['qte_retiree'] ?>" value="0"></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <button type="submit" name="action" value="retour">Enregistrer le retour</button>
    </form>

<?php else: ?>
    <?php if ($actions !== []): ?>
        <form method="post" action="index.php?action=traiter" class="carte">
            <?= $this->jeton() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php if (in_array('preparer', $actions)): ?>
                <button type="submit" name="action" value="preparer">Commencer la préparation</button>
            <?php elseif (in_array('prete', $actions)): ?>
                <button type="submit" name="action" value="prete">Commande prête</button>
            <?php elseif (in_array('valider', $actions)): ?>
                <button type="submit" name="action" value="valider">Valider le retour</button>
            <?php elseif (in_array('liberer', $actions)): ?>
                <button type="submit" name="action" value="liberer">Libérer les caisses réservées</button>
            <?php elseif (in_array('cloturer', $actions)): ?>
                <button type="submit" name="action" value="cloturer">Clôturer et rembourser <?= $this->euros($commande['rembourse']) ?></button>
            <?php endif; ?>
        </form>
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
            <?php if ($rendue): ?> &middot; <?= $commande['statut'] === 'CLOTUREE' ? 'remboursé' : 'à rembourser' ?> : <strong><?= $this->euros($commande['rembourse']) ?></strong><?php endif; ?>
        </p>
    <?php endif; ?>
<?php endif; ?>

<?php if ($documents !== []): ?>
    <h2>Documents</h2>
    <ul>
        <?php foreach ($documents as $d): ?>
            <li><a href="index.php?action=telecharger&id=<?= $d['id_document'] ?>" target="_blank"><?= $this->e($d['titre']) ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
