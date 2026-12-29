<?php
class ConditionnementLotForm extends LotForm
{

    public function __construct(acCouchdbJson $object, $options = array(), $CSRFSecret = null) {
        parent::__construct($object, $options, $CSRFSecret);
        $this->getDocable()->remove();
        $this->getValidatorSchema()->setOption('allow_extra_fields', true);
    }

    public function configure() {
        
	parent::configure();

        if(ConditionnementConfiguration::getInstance()->hasContenances()){
          $this->setWidget('centilisation', new bsWidgetFormChoice(array('choices' => $this->getContenances())));
          $this->setValidator('centilisation', new sfValidatorChoice(array('required' => false, 'choices' => array_keys($this->getContenances()))));
        }

        $this->widgetSchema->setNameFormat('[%s]');
    }

    protected function getContenances(){
      $contenances = ConditionnementConfiguration::getInstance()->getContenances();
      $contenances_merged = array_keys(array_merge(array("" => ""), $contenances["bouteille"], $contenances["bib"]));
      $contnenance_displaying = array_combine($contenances_merged, $contenances_merged);
      return $contnenance_displaying;
    }

    protected function updateDefaultsFromObject() {
        parent::updateDefaultsFromObject();
        if (!$this->getObject()->centilisation) {
            $this->setDefault('centilisation', ConditionnementConfiguration::DEFAUT);
        }
    }

    public function getProduits()
    {
        $produits = array();
        $has_all_produits = $this->all_produits || (($this->getObject()->getDocument()->type == ConditionnementClient::TYPE_MODEL) && ConditionnementConfiguration::getInstance()->hasAllProduits());
        foreach ($this->getObject()->getDocument()->getConfigProduits() as $produit) {
            if(!$has_all_produits && !$produit->isRevendicationParLots()) {
                continue;
            }
            if (!$produit->isActif() && (strpos($produit->getHash(), '/VMQ/') === false || strpos($produit->getHash(), '/MOU/') === false || strpos($produit->getHash(), '/EFF/') === false)) {
                continue;
            }
            if ($produit->isActif() && strpos($produit->getHash(), '/VDB/')) {
                continue;
            }
            if (strpos($hash, '/VMQ/') !== false || strpos($hash, '/MOU/') !== false || strpos($hash, '/EFF/') !== false) {
                $produits[$hash] = $produit->getLibelleComplet();
            }
            $produits[$produit->getHash()] = $produit->getLibelleComplet();
        }
        return array_merge(array('' => ''), $produits);
    }


}
