<h3 class="mt-0">{{  libelleTournee() }}</h3>
<hr class="mt-2 mb-4" />
<div id="map" style="height: 70vh;"></div>
<hr />

<table class="table table-bordered table-stripped">
    <thead>
        <tr>
            <th style="width: 0;"></th>
            <th>Opérateurs</th>
            <th>Produit</th>
            <th class="text-center" style="width: 0;">Parcelles&nbsp;sélectionnées</th>
            <th class="text-center" style="width: 0;">Superficie&nbsp;sélectionnée</th>
            <th class="text-center" style="width: 0;">Heure&nbsp;de&nbsp;début</th>
        </tr>
    </thead>
    <tbody>
        <tr :class="{ 'text-muted': nbParcellesSelectionnees(controle._id) == 0 }" v-for="(controle, numero, index) in controlesSorted" :key="controle._id">
            <td><span v-if="nbParcellesSelectionnees(controle._id) > 0" class="label label-primary lead" style="border-radius: 24px;cursor:pointer;" :title="controle._id" @click="navigator.clipboard.writeText(controle._id)">{{ index + 1 }}</span></td>
            <td>
                <RouterLink :to="{ name: 'operateur', params: { id: controle._id } }">{{ controle.declarant.nom }}</RouterLink>
                <span class="pull-right" v-if="hasWarningGeojson(controle._id)">
                    <i class="glyphicon glyphicon-warning-sign text-warning" style="cursor:help" title="Données géographiques manquantes"></i>
                </span>
            </td>
            <td class="text-center">{{ controles[controle._id].produit_libelle }}</td>
            <td class="text-center">{{ nbParcellesSelectionnees(controle._id) }} / {{ nbParcelles(controle._id) }} <small>parcelle(s)</small></td>
            <td class="text-center">{{ pourcentageSelectionne(controle._id) }}%</td>
            <td class="text-center">{{ controles[controle._id].heure_tournee }}</td>
        </tr>
    </tbody>
</table>

<div class="row">
    <div class="col-xs-3"> &nbsp; </div>
    <div class="col-xs-6 text-center"><a class="btn btn-primary" href="<?php echo url_for("controle_index") ?>">Quitter l'App Orga</a></div>
    <div class="col-xs-3"><a class="btn btn-success pull-right" href="#" onclick="return document.getElementById('btn_save').click();"><span class="glyphicon glyphicon-check"></span> Valider l'organisation</a></div>
</div>
