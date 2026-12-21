
<ol class="breadcrumb">
    <li><a href="<?php echo url_for('parcellaire'); ?>">Parcellaire</a></li>
  <li><a href="<?php echo url_for('parcellaire_declarant', $etablissement); ?>">Parcellaire de <?php echo $etablissement->getNom() ?> (<?php echo $etablissement->identifiant ?>) </a></li>
  <?php if($parcelle): ?>
  <li><span class="text-muted">Edition de la parcelle <?php echo $parcelle->parcelle_id; ?></span></li>
  <?php endif; ?>
</ol>

<h1>Édition de la parcelle <?php echo $parcelle->parcelle_id; ?></h1>

<?php if ($parcellaire->attribute_modifications->exist($parcelle->parcelle_id)): ?>
<h2>Listing des modification effectuées par rapport au CVI</h2>

<table class="table">
<?php foreach($parcellaire->attribute_modifications->get($parcelle->parcelle_id) as $date => $action): ?>
    <tr>
        <td><?php echo $action->action; ?></td>
        <td><?php echo $action->key; ?></td>
        <td><code><?php echo $action->value_origin;?></code> devient <code><?php echo $action->value_new; ?></code></td>
        <td><a href="<?php echo url_for('parcelle_modification_delete', array('parcelle_id' => $parcelle->parcelle_id, 'id' => $parcellaire->_id, 'date' => $date)); ?>">x</a></td>
    </tr>
<?php endforeach; ?>
</table>

<?php endif; ?>

<h2>Ajout d'une modification</h2>
<form class="form-horizontal" role="form" method="post">
    <?php echo $form->renderHiddenFields(); ?>
    <?php echo $form->renderGlobalErrors(); ?>
    <?php foreach (array('source_produit_libelle', 'superficie') as $formkey): ?>
        <div class="form-group">
            <?php
            echo $form[$formkey]->renderError();
            echo $form[$formkey]->renderLabel(null, array("class" => "col-xs-4 control-label")); ?>
            <div class="col-xs-4"><?php echo $form[$formkey]->render(); ?></div>
        </div>
    <?php endforeach; ?>
    <center>
        <a href="<?php echo url_for('parcellaire_visualisation', $parcellaire); ?>" class="btn btn-default">Annuler</a>
        <input type="submit" class="btn btn-success" value="Modifier"/>
    </center>
</form>
