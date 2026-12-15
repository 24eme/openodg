<ol class="breadcrumb">
  <li><a href="<?php echo url_for('controle_index'); ?>">Contrôles</a></li>
  <li><a href="<?php echo url_for('controle_operateur', $controle->getEtablissementObject()); ?>"><?php echo $controle->declarant->nom ?> (<?php echo $controle->identifiant ?> - <?php echo $controle->declarant->cvi ?>)</a></li>
  <li class="active"><a href="">Affecter une date de tournée</a></li>
</ol>

<h2 class="mb-4">Affecter une date de tournée au controle</h2>

<div class="well">
    <?php include_partial('etablissement/blocDeclaration', ['etablissement' => $controle->getEtablissementObject()]); ?>
</div>

<div class="row">
    <div class="col-xs-offset-2 col-xs-8">
        <form method=POST class="form-horizontal">
            <div class="form-group">
                <label class="col-sm-4 control-label" for="date_tournee">Date de la tournée</label>
                <div class="col-sm-4"><input class="form-control" name="date_tournee" id="date_tournee" type="date" value="<?php echo $controle->date_tournee; ?>"<?php if($controle->type_tournee): ?> required="required"<?php endif ?> /></div>
            </div>
            <div class="form-group">
                <label class="col-sm-4 control-label" for="type_tournee">Type de tournée</label>
                <div class="col-sm-4">
                    <select class="form-control" name="type_tournee" id="type_tournee" required="required">
                        <option></option>
                        <?php foreach(ControleClient::getInstance()->getTypes() as $type): ?>
                            <option value="<?php echo $type; ?>"<?php if ($type == $controle->type_tournee): ?> selected="selected"<?php endif ?>><?php echo $type; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <a title='Les agents sont des contacts configurés avec le tag "agent_controle".' data-placement="bottom" data-toggle="tooltip" class="btn-tooltip btn btn-md" style=""><span class="glyphicon glyphicon-question-sign"></span></a>
                <label class="col-sm-4 control-label" for="agent_identifiant">Agent</label>
                <div class="col-sm-4">
                    <select class="form-control" name="agent_identifiant" id="agent_identifiant"<?php if($controle->type_tournee): ?> required="required"<?php endif ?>>
                        <option></option>
                        <?php foreach ($agents as $agent): ?>
                            <option value="<?php echo $agent->identifiant ?>"<?php if ($agent->identifiant == $controle->agent_identifiant): ?> selected="selected"<?php endif ?>><?php echo $agent->getNomAAfficher() ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-4 control-label" for="type_produit">Produit(s)</label>
                <div class="col-sm-4">
                    <select class="form-control" name="type_produit" id="type_produit"<?php if($controle->type_tournee): ?> required="required"<?php endif ?>>
                        <option></option>
                        <?php foreach (ControleConfiguration::getInstance()->getPoolProduits() as $key => $poolProduit): ?>
                            <option value="<?php echo $key ?>"<?php if ($key == $controle->type_produit): ?> selected="selected"<?php endif ?>><?php echo $poolProduit['libelle'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row mt-5">
                <div class="col-xs-6 text-left">
                    <a class="btn btn-default" href="<?php echo url_for('controle_operateur', array('identifiant' => $controle->identifiant)); ?>"><span class="glyphicon glyphicon-chevron-left"></span> Retour</a>
                </div>
                <div class="col-xs-6 text-right">
                    <button class="btn btn-primary" type="submit">Valider</button>
                </div>
            </div>
        </form>
    </div>
</div>
