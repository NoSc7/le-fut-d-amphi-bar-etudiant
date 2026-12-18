<?php
/** @var array $documents  @var bool $coordination */
$this->titre = 'Documents';
$categories = ['BON' => 'Bon de retrait', 'RETOUR' => 'Fiche de retour', 'GESTION' => 'Gestion (interne)'];
?>
<h1>Documents</h1>
<?php if ($documents === []): ?>
    <p class="discret">Aucun document pour l'instant.</p>
<?php else: ?>
    <table>
        <tr><th>Document</th><th>Type</th><th>Par</th><th>Date</th></tr>
        <?php foreach ($documents as $d): ?>
            <tr>
                <td><a href="index.php?action=telecharger&id=<?= $d['id_document'] ?>" target="_blank"><?= $this->e($d['titre']) ?></a></td>
                <td><?= $categories[$d['categorie']] ?></td>
                <td><?= $this->e($d['prenom'] . ' ' . $d['nom']) ?></td>
                <td><?= $this->date($d['date_depot']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if ($coordination): ?>
    <form method="post" action="index.php?action=deposer" enctype="multipart/form-data" class="carte">
        <h2>Déposer un document de gestion</h2>
        <?= $this->jeton() ?>
        <label>Titre <input type="text" name="titre" maxlength="150" required></label>
        <label>Fichier (PDF, Word, Excel, image ; 5 Mo max) <input type="file" name="fichier" required></label>
        <button type="submit">Déposer</button>
    </form>
<?php endif; ?>
