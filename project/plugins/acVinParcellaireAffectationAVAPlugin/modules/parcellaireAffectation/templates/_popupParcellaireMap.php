<div class="modal fade" id="popupParcellaireMap" role="dialog" aria-labelledby="Voir votre parcellaire" aria-hidden="true">
    <div class="modal-dialog col-12" style="height: 580px; margin-bottom: 20px; width:1144px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h2 class="modal-title" id="myModalLabel">Parcellaire au <?php echo Date::francizeDate($parcellaire->getParcellaire()->date); ?> <small class="text-muted"><?= $parcellaire->getParcellaire()->source ?></small></h2>
                <h3>Cette carte ne représente pas la sélection de l'affectation parcellaire</h3>
            </div>
            <div class="modal-body">
                <?php if ($parcellaire->getParcellaire() && $parcellaire->getParcellaire()->hasParcelles()): ?>
                    <?php $parcellesByCommune = $parcellaire->getParcellaire()->getParcellesByCommune(false);
                    $import = $parcellaire->getParcellaire()->getGeoJson(); ?>

                    <?php if($parcellaire->getParcellaire() && $parcellaire->getParcellaire()->getGeoJson() != false): ?>
                        <div>
                            <a name="carte"></a>
                            <?php include_partial('parcellaire/parcellaireMap', array('parcellaire' => $parcellaire->getParcellaire())); ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            </div>

        </div>
    </div>
</div>

<script type="text/javascript">
var parcelleToShow = null;
document.addEventListener("DOMContentLoaded", function () {
    $('#popupParcellaireMap').on('shown.bs.modal', function () {
      map.invalidateSize();
      zoomOnMap();
      if(parcelleToShow) {
        showParcelle(parcelleToShow)
        parcelleToShow = null;
      }
    });
  })
</script>
