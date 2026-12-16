<?php

class ParcellaireEditParcelleForm extends sfForm
{
    public function __construct($parcelle, $options = array(), $CSRFSecret = null)
    {
        $this->parcelle = $parcelle;
        parent::__construct(array(), $options, $CSRFSecret);
    }
    public function configure() {
        $this->setWidget('source_produit_libelle', new bsWidgetFormInput());
        $this->setValidator('source_produit_libelle', new sfValidatorString());
        $this->setWidget('superficie', new bsWidgetFormInputFloat());
        $this->setValidator('superficie', new sfValidatorNumber());
        $this->setDefaults(array('source_produit_libelle' => $this->parcelle->source_produit_libelle, 'superficie' => $this->parcelle->superficie));
        $this->widgetSchema->setNameFormat('parcelle_edit[%s]');
    }

    public function doSave()
    {

        if ($this->parcelle->source_produit_libelle != $this->getValue('source_produit_libelle')) {
            $this->parcelle->getDocument()->addAttributeModification($parcelle, 'source_produit_libelle', $this->getValue('source_produit_libelle'));
            print_r(['modification du libelle', $this->parcelle->getDocument()->attribute_modifications]);exit;
        }

        if ($this->parcelle->superficie != $this->getValue('superficie')) {
            $this->parcelle->getDocument()->addAttributeModification($parcelle, 'superficie', $this->getValue('superficie'));
            print_r(['modification du superficie', $this->parcelle->getDocument()->attribute_modifications]);exit;
        }
    }

}
