
<ol class="breadcrumb">
    <li><a href="<?php echo url_for('parcellaire'); ?>">Parcellaire</a></li>
  <li><a href="<?php echo url_for('parcellaire_declarant', $etablissement); ?>">Parcellaire de <?php echo $etablissement->getNom() ?> (<?php echo $etablissement->identifiant ?>) </a></li>
  <?php if($parcelle): ?>
  <li><span class="text-muted">Modifications</span></li>
  <?php endif; ?>
</ol>

<h1>Modifications du parcellaire <?php echo $parcellaire->_id; ?></h1>

<?php foreach($parcellaire->attribute_modifications as $parcelle_id => $modifs): ?>
<h2>Parcelle <?php echo $parcelle_id; ?></h2>
<?php foreach($modifs as $date => $action): ?>
    <table class="table">
    <tr <?php if (!$action->executed): ?> class="alert alert-warning"<?php endif; ?>>
        <td><?php if (!$action->executed): ?> /!\ ERREUR <?php endif; ?></td>
        <td><?php echo $action->action; ?></td>
        <td><?php echo $action->key; ?></td>
        <td><code><?php echo $action->value_origin;?></code> devient <code><?php echo $action->value_new; ?></code></td>
        <td><a href="<?php echo url_for('parcelle_modification_delete', array('parcelle_id' => $parcelle_id, 'id' => $parcellaire->_id, 'date' => $date)); ?>">x</a></td>
    </tr>
    </table>
<?php endforeach; ?>
<?php endforeach; ?>
<a href="<?php echo url_for('parcellaire_visualisation', array('id' => $parcellaire->_id)); ?>" class="btn btn-default">Retour au parcellaire</a>
