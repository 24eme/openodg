<?php use_helper("Date"); ?>
<?php use_helper('Lot'); ?>
<?php use_helper('TemplatingPDF'); ?>

<style>
    <?php echo style(); ?>
    table {
        font-size: 12px;
    }

    th {
        font-weight: bold;
    }
</style>

<br/>
<br/>
<table border="1" style="text-align:center;padding:10px;">
  <tr><td>FICHE DE NON <?php echo $lot->isLibelleAcceptable() ? 'ACCEPTABILITÉ' : 'CONFORMITÉ'?><br/>NC<?php echo $lot->unique_id ?></td></tr>
  <tr>
    <td style="width: 50%">
      <strong>Opérateur :</strong> <?php echo $etablissement->raison_sociale ?><br>
      <strong>Adresse :</strong> <?php echo $etablissement->adresse .' '. $etablissement->adresse_complementaire .'<br/>'. $etablissement->code_postal .' '.$etablissement->commune ?>
    </td>
    <td style="width: 50%">
      <strong>Tél :</strong> <?php echo $etablissement->telephone_bureau ?> - <strong>Fax :</strong> <?php echo ($etablissement->fax) ?? '-' ?><br/>
      <strong>Courriel :</strong> <?php echo $etablissement->email ?><br/>
      <strong>CVI :</strong> <?php echo $etablissement->cvi ?> - <strong>N°SIRET :</strong> <?php echo $etablissement->siret ?>
    </td>
  </tr>
  <tr><td style="width: 100%">Lot non <?php echo $lot->isLibelleAcceptable() ? 'acceptable' : 'conforme'?> à la dégustation, <strong><?php echo $lot->getTextPassage(); ?></strong></td></tr>
  <tr><td>Commission de Dégustation réunie le : <?php echo format_date($degustation->date, "P", "fr_FR"); ?></td></tr>
</table>

<p style="text-align: center"><strong>Lot concerné par la non-<?php echo $lot->isLibelleAcceptable() ? 'acceptabilité' : 'conformité'?> : <?php echo showProduitCepagesLot($lot, false) ?></strong></p>

<table border="1" cellpadding=0 cellspacing=0 style="text-align: center;">
  <tr>
    <th style="width: 25%">N° Dos / N° Lot</th>
    <th style="width: 15%">N°Lgt OP</th>
    <th style="width: 50%">Produit</th>
    <th style="width: 10%">Volume<br/>(hl)</th>
  </tr>
  <tr>
    <td><?php echo $lot->numero_dossier ?> / <?php echo $lot->numero_archive ?></td>
    <td><?php echo $lot->numero_logement_operateur ?></td>
    <td><?php echo showProduitCepagesLot($lot, false); ?><br/><?php if ($lot->exist('degustation_date')): ?><small style="color:gray;"><?php echo $lot->getDestinationShort().' - '.Date::francizeDate(DateTime::createFromFormat('Y-m-d', $lot->destination_date)->format('d/m/Y')); ?></small><?php endif; ?></td>
    <td><?php echo sprintf("%.2f", $lot->volume) ?></td>
  </tr>
</table>

<br/>
<br/>

<table border="1">
  <tr>
    <td>
      <strong>Description de l'anomalie (<?php echo $lot->getTextPassage(); ?>)</strong><br/><br/>
      <strong>Gravité :</strong> <?php echo $lot->getLibelleConformite() ?><br/>
      <strong>Motif :</strong> <?php echo $lot->motif ?><br/>
      <strong>Observations constatées :</strong> <?php echo $lot->observation ?>
      <br/>
    </td>
  </tr>
  <tr>
    <td>
      <strong>Action proposée</strong>
      <ul>
        <?php if ($lot->isSecondPassage() || $lot->conformite == Lot::CONFORMITE_NONCONFORME_GRAVE || $lot->conformite == Lot::CONFORMITE_NONCONFORME_ETAT || $lot->conformite == Lot::CONFORMITE_NONCONFORME): ?>
        <li>Recours OC/OI</li>
        <?php else: ?>
        <li>Mise en place d'une pratique oenologique permettant la disparition du défaut constaté</li>
        <?php endif ?>
        <?php if (str_contains($lot->id_document_provenance, 'CONDITIONNEMENT') === false): ?>
            <li>Déclassement du lot concerné en vin sans indication géographique (Vin de France)</li>
        <?php endif ?>
      </ul>
    </td>
  </tr>
</table>

<table border="1">
<tr>
  <td style="width: 32%;"><strong>Date&nbsp;d'envoi&nbsp;de&nbsp;la&nbsp;fiche&nbsp;:</strong><br /><?php echo format_date($lot->email_envoye, 'dd/MM/yyyy') ?></td>
  <td style="width: 32%;"><strong>Date&nbsp;de&nbsp;Notification&nbsp;:</strong><br /><?php echo format_date($lot->email_envoye, 'dd/MM/yyyy') ?></td>
  <td style="width: 36%"><strong>Signature&nbsp;du&nbsp;responsable&nbsp;de&nbsp;l'ODG&nbsp;:</strong><br/><?php echo Organisme::getInstance(null, 'degustation')->getResponsable() ?></td>
</tr>
</table>
<?php if ($lot->isSecondPassage() || $lot->conformite == Lot::CONFORMITE_NONCONFORME_GRAVE || $lot->conformite == Lot::CONFORMITE_NONCONFORME_ETAT || $lot->conformite == Lot::CONFORMITE_NONCONFORME): ?>
<p><strong>Décision de l'opérateur : à <i>remplir</i> par l'opérateur et à retourner OBLIGATOIREMENT à l'ODG et à l'OI.</strong></p>
<?php else: ?>
<p><strong>Décision de l'opérateur : à <i>remplir</i> par l'opérateur et à retourner.</strong></p>
<?php endif ?>


<table border="1">
  <tr style="text-align: center;">
    <td>
      <br/><?php echo tdStart() ?> <?php echo echoCheck('Déclassement', false) ?><br/>
    </td>
    <td>
      <?php if ($lot->isSecondPassage() || $lot->conformite == Lot::CONFORMITE_NONCONFORME_GRAVE || $lot->conformite == Lot::CONFORMITE_NONCONFORME_ETAT || $lot->conformite == Lot::CONFORMITE_NONCONFORME): ?>
        <br/><?php echo tdStart() ?> <?php echo echoCheck('Recours OC/OI (Frais à ma charge)', false) ?><br/>
      <?php else: ?>
        <br/><?php echo tdStart() ?> <?php echo echoCheck('Nouvelle dégustation', false) ?><br/>
      <?php endif ?>
    </td>
  </tr>
  <tr style="height: 250px">
    <td> Date :<br/><br/><br/><br/><br/><br/></td>
    <td> Signature opérateur :<br/><br/><br/><br/><br/><br/></td>
  </tr>
</table>
