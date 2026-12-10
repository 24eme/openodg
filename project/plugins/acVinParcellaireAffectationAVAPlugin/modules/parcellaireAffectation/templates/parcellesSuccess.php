<?php use_helper('Float'); ?>
<?php include_partial('parcellaireAffectation/breadcrumb', array('parcellaire' => $parcellaire )); ?>
<?php include_partial('step', array('step' => 'parcelles', 'parcellaire' => $parcellaire));
$isVtSgn = is_string($appellationNode) && ($appellationNode == ParcellaireAffectationClient::APPELLATION_VTSGN);
?>

<div class="page-header">
    <h2>Saisie des <?php if ($parcellaire->isIntentionCremant()): ?>intentions de production<?php else: ?>parcelles<?php endif; ?><?php echo ($parcellaire->isParcellaireCremant()) ? ' de Crémant' : ''; ?></h2>
</div>

<?php if(count($parcellaire->declaration->getProduitsCepageDetails())): ?>
<a href="<?php echo url_for('parcellaire_scrape_douane', array('sf_subject' => $parcellaire->getEtablissementObject(), 'url' => url_for('parcellaire_parcelles_update_cvi', array('id' => $parcellaire->_id, 'appellation' => $appellation)))) ?>" class="btn btn-sm btn-warning pull-right ajax" style="margin-bottom: 10px;"><i class="glyphicon glyphicon-refresh"></i> Mettre à jour les parcelles via Prodouane</a>
<?php endif; ?>

<ul style="margin-top: 0;" class="nav nav-tabs">
    <?php
    $selectedAppellationName = "";
    foreach ($parcellaireAppellations as $appellationKey => $appellationName) :
        $isSelectedAppellation = ($appellation == $appellationKey);
        if (!$selectedAppellationName && $isSelectedAppellation) {
            $selectedAppellationName = $appellationName;
        }
        ?>
        <li role="presentation" class="<?php echo ($isSelectedAppellation) ? 'active' : '' ?>"><a href="<?php echo url_for('parcellaire_parcelles', array('id' => $parcellaire->_id, 'appellation' => $appellationKey)) ?>" class="ajax"><?php echo $appellationName; ?></a></li>
    <?php endforeach; ?>
</ul>

<?php if ($recapParcellaire): ?>
	<h3>Parcelles déjà déclarées dans votre affectation parcellaire Crémant <small>(celles-ci ne sont pas à redéclarer)</small></h3>
	<div id="bloc_recap" style="height: 160px; overflow: hidden; position: relative;">
		<?php include_partial('parcellaireAffectation/recap', array('parcellaire' => $recapParcellaire, 'notitle' => true)); ?>
		<div style="width: 100%; position: absolute; height: 70px; bottom: 0;  background: linear-gradient(to bottom, transparent, white);"></div>
	</div>
	<div class="text-center">
		<button id="btn_recap_voir_tout" class="btn btn-sm btn-link"><span class="glyphicon glyphicon-chevron-down"></span> Voir tout</button>
		<button id="btn_recap_voir_moins" class="btn btn-sm btn-link hidden"><span class="glyphicon glyphicon-chevron-up"></span> Voir moins</button>
	</div>
	<script>
		document.getElementById('btn_recap_voir_tout').addEventListener('click', function() {
			this.classList.add('hidden');
			document.getElementById('btn_recap_voir_moins').classList.remove('hidden')
			document.getElementById('bloc_recap').style.height = 'auto';
		});

		document.getElementById('btn_recap_voir_moins').addEventListener('click', function() {
			this.classList.add('hidden');
			document.getElementById('btn_recap_voir_tout').classList.remove('hidden')
			document.getElementById('bloc_recap').style.height = '160px';
		});
	</script>
<?php endif; ?>

<?php if ($sf_user->hasFlash('warning')): ?>
    <div class="alert alert-warning" role="alert"><?php echo $sf_user->getFlash('warning') ?></div>
<?php endif; ?>

<form action="<?php echo url_for('parcellaire_parcelles', array('id' => $parcellaire->_id, 'appellation' => $appellation)); ?>" method="post" class="form-horizontal ajaxForm parcellaireForm">
    <?php echo $form->renderHiddenFields(); ?>
    <?php echo $form->renderGlobalErrors(); ?>

    <div class="row">
        <?php if ($appellation == ParcellaireAffectationClient::APPELLATION_VTSGN): ?>
            <div class="col-xs-12">
                <p><strong>&nbsp;Pour affecter une parcelle en mention VT ou SGN, cliquez sur la ligne.</strong></p>
            </div>
        <?php endif; ?>
        <div class="col-xs-12">
			<p style="margin-top: -10px; margin-bottom: 5px;"><a href="javascript:void(0)" id="btn-switchactive-all" data-status="affecter" data-target="#listes_cepages" data-check="<span class='glyphicon glyphicon-check'></span>&nbsp;Sélectionner toutes les parcelles (même celles filtrées)" data-remove="<span class='glyphicon glyphicon-remove'></span>&nbsp;Désélectionner toutes les parcelles (même celles filtrées)"><span class='glyphicon glyphicon-check'></span>&nbsp;Sélectionner toutes les parcelles (même celles filtrées)</a></p>

            <div>
                <input type="text" name="recherche" id="parcelles_filter" class="form-control" placeholder="Filtrer par cépage, commune, appellation, ..." aria-describedby="" value="" data-target="table.tableParcellaire" autocomplete="off">
            </div>

            <div id="listes_cepages" class="list-group">
                <?php if (count($parcelles)) : ?>
                    <table class="table table-striped tableParcellaire">
                        <thead>
                            <tr>
                                <th class="col-xs-1 text-center">Affectée</th>
                                <th class="col-xs-3 text-center">Appellation</th>
                                <th class="col-xs-2 text-center">Commune</th>
                                <th class="col-xs-1 text-center">Section / Numéro</th>
                                <?php if(!is_object($appellationNode) || $appellationNode->getConfig()->hasLieuEditable()):  ?>
                                <th class="col-xs-2 text-center">Lieu-dit revendiqué
                                    <?php  if(is_object($appellationNode) && strpos($appellationNode->getHash(), 'LIEUDIT')): ?>
                                    <p class="small text-muted" style="margin:0;">Lieu-dit cadastral</p>
                                    <?php endif; ?>
                                </th>
                                <?php endif; ?>
								<th class="col-xs-2 text-center">Cépage</th>
                                <th class="col-xs-1 text-center">Superficie</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tabindex = 1;
                            foreach ($parcelles as $key => $parcelle):
                                $attention_ret = ($attention && ($attention == $parcelle->getHashForKey()));
                                $erreur_ret = ($erreur && ($erreur == $parcelle->getHashForKey()));
                                $class = ($erreur_ret || $attention_ret) ? 'error_field_to_focused' : '';
                                $styleErr = ($attention_ret) ? 'style="border-style: solid; border-width: 0.2em; border-color: darkorange;"' : "";
                                $styleWar = ($erreur_ret) ? 'style="border-style: solid; border-width: 1px; border-color: darkred;"' : "";
                                ?>
                                <tr <?php echo $styleErr . $styleWar; ?> >
                                    <td class="text-center">
                                        <label class="switch-xl avaParcellAffec">
                                            <?php
                                            if (isset($form['produits'][$parcelle->getHashForKey()]['vtsgn'])) {
                                                echo $form['produits'][$parcelle->getHashForKey()]['vtsgn']->render();
                                            } else {
                                                echo $form['produits'][$parcelle->getHashForKey()]['active']->render();
                                            }
                                            ?>
                                            <span class="slider-xl round"></span>
                                        </label>
                                    </td>
									<td><?php echo $parcelle->getAppellationLibelle((isset($form['produits'][$parcelle->getHashForKey()]['vtsgn']))); ?>
                                    <?php if(is_object($appellationNode) && strpos($appellationNode->getHash(), 'LIEUDIT') !== false): ?>
                                    <?php $aires = $parcelle->getParcelleParcellaire() ? array_keys($parcelle->getParcelleParcellaire()->getIsInAires()->getRawValue()) : [] ?>
                                    <?php $aires = array_filter($aires, function($value) { return strpos($value, 'Alsace Lieu-dit élargi') === 0; }); ?>
                                    <?php array_walk($aires, function(&$item) { $item = str_replace('Alsace Lieu-dit élargi ', '', $item); }); ?>
                                    <?php if(count($aires)): ?><p style="margin: 0;" class="small text-muted"><span style="cursor: help; text-decoration: underline dotted;" title="Cette parcelle est sur les aires : <?php echo implode(", ", $aires) ?>">Aires</span> : <?php echo implode(", ", $aires) ?></p><?php endif; ?><?php endif; ?></td>
                                    <td><?php echo $parcelle->getCommune(); ?></td>
                                    <td class="text-right" style="position: relative;"><?php echo $parcelle->getSection(); ?> <?php echo $parcelle->getNumeroParcelle(); ?> <a href="" onclick="parcelleToShow='<?php echo $parcelle->idu ?>'; document.getElementById('voir_la_carte').click(); return false;" class="btn btn-link" style="position:absolute; left: -8px; top: 10px; opacity: 0.7;" title="voir sur la carte"><small><i class="glyphicon glyphicon-map-marker"></i></small></a></td>
                                    <?php if(!is_object($appellationNode) || $appellationNode->getConfig()->hasLieuEditable()):  ?>
                                        <td>
                                            <?php echo $parcelle->getLieuLibelle() ? $parcelle->getLieuLibelle() : '<p style="margin:0;"> - </p>'; ?>
                                            <?php if($parcelle->getLieuDitCadastral() && strpos($parcelle->getProduitHash(), 'LIEUDIT')) : ?>
                                                <p class="small text-muted" style="margin:0;"><?php echo $parcelle->getLieuDitCadastral() ?></p>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td><?php echo $parcelle->getCepageLibelle(); ?></td>
                                    <td class="text-right" style="position: relative;">
                                        <?php echoFloatFr($parcelle->getSuperficie(ParcellaireClient::PARCELLAIRE_SUPERFICIE_UNIT_ARE), 2) ?> <small class="text-muted">ares</small>
                                        <span style="position: absolute; right: -20px;">
                                        <?php if (!$isVtSgn || $parcelle->isFromAppellation(ParcellaireAffectationClient::APPELLATION_ALSACEBLANC)): ?>
                                           <a class="btn btn-link btn-xs ajax" href="<?php echo url_for('parcellaire_parcelle_modification', array('id' => $parcellaire->_id, 'appellation' => $appellation, 'parcelle' => $parcelle->getHashForKey())); ?>" ><span class="glyphicon glyphicon-pencil"></span></a>
                                        <?php else: ?>
                                           <span class="btn btn-link btn-xs opacity-md" data-toggle="tooltip" title="Cette parcelle provient d'un autre onglet, elle n'est modifiable qu'à son origine"><span class="glyphicon glyphicon-pencil"></span></span>
                                       <?php endif; ?>
                                       </span>
                                    </td>
                                </tr>
                                <?php
                                $tabindex++;
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif(!count($parcellaire->declaration->getProduitsCepageDetails())): ?>
				<p class="text-muted">Nous n'avons trouvé aucune parcelle, vous pouvez <a class="btn btn-default" href="<?php echo url_for('parcellaire_scrape_douane', array('sf_subject' => $parcellaire->getEtablissementObject(), 'url' => url_for('parcellaire_parcelles_update_cvi', array('id' => $parcellaire->_id, 'appellation' => $appellation)))) ?>"><i class="glyphicon glyphicon-refresh"></i> Récupérer vos parcelles depuis Prodouane</a></p>
			<?php else: ?>
                <p class="text-muted">Vous n'avez aucune <?php if ($parcellaire->isIntentionCremant()): ?>intention de production<?php else: ?>parcelle<?php endif; ?> à affecter dans cette appellation.</p><br/>
            <?php endif; ?>
            <?php if($sf_user->isAdmin()): ?>
            <div class="text-left">
                <button class="btn btn-sm btn-warning ajax" data-toggle="modal" data-target="#popupForm" type="button"><span class="glyphicon glyphicon-plus-sign"></span>&nbsp;&nbsp;Ajouter une parcelle</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="row row-margin row-button">
        <div class="col-xs-4">
            <?php if ($isVtSgn) : ?>
                <a href="<?php echo url_for('parcellaire_parcelles', array('id' => $parcellaire->_id, 'appellation' => "GRDCRU")); ?>" class="btn btn-primary btn-lg btn-upper btn-primary-step"><span class="eleganticon arrow_carrot-left"></span>&nbsp;&nbsp;Précédent</a>
            <?php elseif ($appellationNode->getPreviousAppellationKey()) : ?>
                <a href="<?php echo url_for('parcellaire_parcelles', array('id' => $parcellaire->_id, 'appellation' => $appellationNode->getPreviousAppellationKey())); ?>" class="btn btn-primary btn-lg btn-upper btn-primary-step"><span class="eleganticon arrow_carrot-left"></span>&nbsp;&nbsp;Précédent</a>
            <?php else : ?>
                <a href="<?php echo url_for("parcellaire_exploitation", $parcellaire) ?>" class="btn btn-primary btn-lg btn-upper"><span class="eleganticon arrow_carrot-left"></span>&nbsp;&nbsp;Précédent</a>
            <?php endif; ?>
        </div>
        <div class="col-xs-4 text-center">
            <button id="voir_la_carte" class="btn btn-warning btn-lg" data-toggle="modal" data-target="#popupParcellaireMap" title="Votre parcellaire" type="button"><span style="display:flex; flex-direction:row; gap:7px;"><svg xmlns="http://www.w3.org/2000/svg" style="align-self:center;" width="16" height="16" fill="currentColor" class="bi bi-map" viewBox="0 0 16 16">
              <path fill-rule="evenodd" d="M15.817.113A.5.5 0 0 1 16 .5v14a.5.5 0 0 1-.402.49l-5 1a.5.5 0 0 1-.196 0L5.5 15.01l-4.902.98A.5.5 0 0 1 0 15.5v-14a.5.5 0 0 1 .402-.49l5-1a.5.5 0 0 1 .196 0L10.5.99l4.902-.98a.5.5 0 0 1 .415.103M10 1.91l-4-.8v12.98l4 .8zm1 12.98 4-.8V1.11l-4 .8zm-6-.8V1.11l-4 .8v12.98z"/>
            </svg>Voir la carte de votre parcellaire</span></button>
        </div>
        <div class="col-xs-4 text-right">
            <?php if ($parcellaire->exist('etape') && $parcellaire->etape == ParcellaireAffectationEtapes::ETAPE_VALIDATION): ?>
                <button id="btn-validation" type="submit" class="btn btn-default btn-lg btn-upper"><span class="glyphicon glyphicon-check"></span>&nbsp;&nbsp;Retourner <small>à la validation</small></button>
            <?php elseif (!$isVtSgn && $appellationNode->getNextAppellationKey()): ?>
                <button type="submit" class="btn btn-default btn-lg btn-upper btn-default-step">Continuer&nbsp;&nbsp;<span class="eleganticon arrow_carrot-right"></span></button>
            <?php else: ?>
                <button type="submit" class="btn btn-default btn-lg btn-upper btn-default">Continuer&nbsp;&nbsp;<span class="eleganticon arrow_carrot-right"></span></button>
                <?php endif; ?>
        </div>
    </div>
</form>

<?php include_partial('parcellaireAffectation/popupAjoutForm', array('url' => url_for('parcellaire_parcelle_ajout', array('id' => $parcellaire->_id, 'appellation' => $appellation)), 'form' => $ajoutForm, 'appellation' => $appellation)); ?>

<?php include_partial('parcellaireAffectation/popupParcellaireMap', array('parcellaire' => $parcellaire)); ?>
