<?php

class parcellaireActions extends sfActions {
    public function executeIndex(sfWebRequest $request)
    {
        if(class_exists("EtablissementChoiceForm")) {
            $this->form = new EtablissementChoiceForm('INTERPRO-declaration', array(), true);
        } elseif(class_exists("LoginForm")) {
            $this->form = new LoginForm();
        }

        if (!$request->isMethod(sfWebRequest::POST)) {

            return sfView::SUCCESS;
        }

        $this->form->bind($request->getParameter($this->form->getName()));

        if(!$this->form->isValid()) {

            return sfView::SUCCESS;
        }

        return $this->redirect('parcellaire_declarant', $this->form->getValue('etablissement'));
    }


    public function executeEtablissementSelection(sfWebRequest $request) {
        $form = new EtablissementChoiceForm('INTERPRO-declaration', array(), true);
        $form->bind($request->getParameter($form->getName()));
        if (!$form->isValid()) {

            return $this->redirect('parcellaire');
        }

        return $this->redirect('parcellaire_declarant', $form->getEtablissement());
    }

    public function executeDeclarant(sfWebRequest $request) {
        $this->secureTeledeclarant();
        $this->etablissement = $this->getRoute()->getEtablissement(
            ParcellaireConfiguration::getInstance()->isStalkerAllowed()
        );
        $this->parcellaire = ParcellaireClient::getInstance()->getLast($this->etablissement->identifiant);
        if(class_exists("EtablissementChoiceForm")) {
            $this->form = new EtablissementChoiceForm(sfConfig::get('app_interpro', 'INTERPRO-declaration'), array('identifiant' => $this->etablissement->identifiant), true);
        }
        if($this->parcellaire && count($this->parcellaire->getParcelles()) > 150) {
            ini_set('memory_limit', '512M');
        }
        $this->setTemplate('parcellaire');
    }

    public function executeVisualisation(sfWebRequest $request) {
        $this->forward404Unless(method_exists($this->getRoute(), 'getParcellaire'));
        $this->secureTeledeclarant();
        $this->parcellaire = $this->getRoute()->getParcellaire();
        $this->etablissement = $this->getRoute()->getEtablissement();
        if(count($this->parcellaire->getParcelles()) > 150) {
            ini_set('memory_limit', '512M');
        }
        $this->setTemplate('parcellaire');
    }

    public function executeScrape(sfWebRequest $request)
    {
        $this->secureTeledeclarant();
        $this->etablissement = $this->getRoute()->getEtablissement(
            ParcellaireConfiguration::getInstance()->isStalkerAllowed()
        );
        $this->noscrape = $request->getParameter('noscrape', false);

        if($request->getParameter('url')) {
            $this->url = $request->getParameter('url');
        }
    }

    public function executeImport(sfWebRequest $request)
    {
        $this->secureTeledeclarant();
        $this->etablissement = $this->getRoute()->getEtablissement(
            ParcellaireConfiguration::getInstance()->isStalkerAllowed()
        );
        $this->noscrape = $request->getParameter('noscrape', false);

        $parcellaire = null;

        try {
            $errors = [];
            $msg = '';

            $ret = ParcellaireClient::getInstance()->scrapeCVIAndSaveInParcellaire($this->etablissement, $errors, $parcellaire, null, !($this->noscrape));
            if (! $ret ) {
                $themsg = [];
                foreach ($errors as $line) {
                    if ((strpos($line, 'router') === false) && ! in_array($line, $themsg) && $line) {
                        $themsg[] = $line;
                    }
                }
                $msg = implode("\n", $themsg);
            }
        } catch (Exception $e) {
            if (sfConfig::get('sf_environment') == 'dev') {
                throw $e;
            }
            $msg = $e->getMessage();
        }

        if (! empty($msg)) {
            $this->getUser()->setFlash('error', $msg);
            return $this->finalRedirect($request);
        }

        $this->redirect('parcellaire_convert_csv', array('parcellaire_id' => $parcellaire->_id, 'url' => $request->getParameter('url')));

    }

    private function finalRedirect($request) {
        if($request->getParameter('url')) {
            return $this->redirect($request->getParameter('url'));
        }

        $this->redirect('parcellaire_declarant', $this->etablissement);
    }

    public function executeConvert(sfWebRequest $request)
    {
        $this->secureTeledeclarant();
        $parcellaire = ParcellaireClient::getInstance()->find($request->getParameter('parcellaire_id'));
        $this->etablissement = $parcellaire->getEtablissementObject();
        try {
            if (! ParcellaireClient::getInstance()->loadParcellaireCSV($parcellaire, $request->getParameter('verbose')) ) {
                $msg = "Erreur dans la conversion des données du CVI";
            }
        } catch (Exception $e) {
            if (sfConfig::get('sf_environment') == 'dev') {
                throw $e;
            }
            $msg = $e->getMessage();
        }

        if (! empty($msg)) {
            $this->getUser()->setFlash('error', $msg);
        }else{
            $this->getUser()->setFlash('success_import', "La mise à jour a été un succès.");
        }

        return $this->finalRedirect($request);
    }

    public function executeCalculPPForm(sfWebRequest $request){
        $this->form = new ParcellaireCalculPPForm();

        if (!$request->isMethod(sfWebRequest::POST)) {
            return sfView::SUCCESS;
        }

        $this->form->bind($request->getParameter($this->form->getName()));

        if (!$this->form->isValid()) {
            return sfView::SUCCESS;
        }

        header("Content-Type: application/pdf; charset=UTF-8");
        header("Content-disposition: attachment; filename=".sprintf('"PARCELLAIRE-PP-%s.pdf"', time()));
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");

        $dgc =  $this->form['dgc']->getValue();
        $cepages = [];
        foreach ($this->form as $key => $cepage) {
            if ($key == 'dgc') {
                continue;
            }
            $cepages[$key] = $cepage->getValue();
        }
        $ods = new ExportCalculPPODS($dgc, $cepages);
        echo $ods->createPDF();

        exit;
    }

    public function executeParcellairePDF(sfWebRequest $request) {
        $this->secureTeledeclarant();

        $parcellaire = $this->getRoute()->getParcellaire();
        $this->forward404Unless($parcellaire);

        header("Content-Type: application/pdf");
        header("Content-disposition: ".sprintf('attachment; filename="PARCELLAIRE-%s-%s.pdf"', $parcellaire->identifiant, $parcellaire->date));
        header("Content-Transfer-Encoding: binary");
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");
        $this->content = $parcellaire->getParcellairePDF();
        echo $this->content;
        exit;
    }

    public function executeParcellaireExportCSV(sfWebRequest $request) {
        $this->secureTeledeclarant();

        $parcellaire = $this->getRoute()->getParcellaire();
        $this->forward404Unless($parcellaire);

        header("Content-Type: application/csv; charset=iso-8859-1");
        header("Content-disposition: attachment; filename=".sprintf('"PARCELLAIRE-%s-%s.csv"', $parcellaire->identifiant, $parcellaire->date));
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");

        $csv = new ExportParcellaireCSV($parcellaire);
        echo iconv("UTF-8", "ISO-8859-1//TRANSLIT", $csv->export());

        exit;
    }

    public function executeParcellaireExportODS(sfWebRequest $request) {
        $this->secureTeledeclarant();

        $parcellaire = $this->getRoute()->getParcellaire();
        $this->forward404Unless($parcellaire);

        header("Content-Type: application/vnd.oasis.opendocument.spreadsheet; charset=UTF-8");
        header("Content-disposition: attachment; filename=".sprintf('"PARCELLAIRE-%s-%s.ods"', $parcellaire->identifiant, $parcellaire->date));
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");

        $ods = new ExportParcellaireControleODS($parcellaire, $request->getParameter('appellation_filter', 'CDP'));
        echo $ods->create();

        exit;
    }

    public function executeParcellaireExportPPODS(sfWebRequest $request) {
        $this->secureTeledeclarant();

        $parcellaire = $this->getRoute()->getParcellaire();
        $this->forward404Unless($parcellaire);

        header("Content-Type: application/vnd.oasis.opendocument.spreadsheet; charset=UTF-8");
        header("Content-disposition: attachment; filename=".sprintf('"PARCELLAIRE-PP-%s-%s.ods"', $parcellaire->identifiant, $parcellaire->date));
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");

        $ods = new ExportParcellairePotentielProductionODS($parcellaire);
        echo $ods->create();

        exit;
    }

    public function executeParcellaireExportPPPDF(sfWebRequest $request) {
        $this->secureTeledeclarant();

        $parcellaire = $this->getRoute()->getParcellaire();
        $this->forward404Unless($parcellaire);

        header("Content-Type: application/pdf; charset=UTF-8");
        header("Content-disposition: attachment; filename=".sprintf('"PARCELLAIRE-PP-%s-%s.pdf"', $parcellaire->identifiant, $parcellaire->date));
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");

        $ods = new ExportParcellairePotentielProductionODS($parcellaire);
        echo $ods->createPDF();

        exit;
    }
    public function executeParcellaireExportKML(sfWebRequest $request) {
        $this->secureTeledeclarant();

        $parcellaire = $this->getRoute()->getParcellaire();
        $this->forward404Unless($parcellaire);

        $has_parcelles = $request->getParameter('with_parcelles', true);
        $has_aires = $request->getParameter('with_aires', true);

        $type = '';
        if ($has_parcelles) {
            $type = 'parcelles';
        }
        if ($has_aires) {
            if ($type) {
                $type .= '-et-';
            }
            $type .= 'aires';
        }

        header("Content-Type: application/vnd.google-earth.kml+xml");
        header("Content-disposition: attachment; filename=".sprintf('"PARCELLAIRE-%s-%s-%s.kml"', $parcellaire->identifiant, $parcellaire->date, $type));
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");

        echo $parcellaire->getKML($has_aires, $has_parcelles);

        exit;
    }

    public function executeParcellaireExportGeoJson(sfWebRequest $request) {
        $this->secureTeledeclarant();

        $parcellaire = $this->getRoute()->getParcellaire();
        $this->forward404Unless($parcellaire);

        header("Content-Type: application/vnd.geo+json");
        header("Content-disposition: attachment; filename=".sprintf('"PARCELLAIRE-%s-%s.geojson"', $parcellaire->identifiant, $parcellaire->date));
        header("Pragma: ");
        header("Cache-Control: public");
        header("Expires: 0");

        echo json_encode($parcellaire->getGeoJsonWithAires());

        exit;
    }


    public function secureTeledeclarant() {
        if(!$this->getUser()->isAdmin() && !$this->getUser()->isStalker() && (!class_exists("SocieteConfiguration") || !SocieteConfiguration::getInstance()->isVisualisationTeledeclaration())) {
            throw new sfError403Exception();
        }
    }

    public function executePotentieldeproduction(sfWebRequest $request) {
        $this->secureTeledeclarant();
        $this->parcellaire = $this->getRoute()->getParcellaire();
        $this->etablissement = $this->getRoute()->getEtablissement();
        $this->potentiel = PotentielProduction::retrievePotentielProductionFromParcellaire($this->parcellaire);
    }

    public function executeParcelleEdit(sfWebRequest $request) {
        if(!$this->getUser()->isAdmin()) {
            throw new sfError403Exception();
        }
        $this->parcellaire = $this->getRoute()->getParcellaire();
        $this->etablissement = $this->parcellaire->getEtablissementObject();
        $this->parcelle = $this->parcellaire->getParcelleFromParcellaireId($request->getParameter('parcelle_id'));

        $this->form = new ParcellaireEditParcelleForm($this->parcelle);
        if ($request->isMethod('post')) {
            $this->form->bind($request->getParameter($this->form->getName()));
            if ($this->form->isValid()) {
                if ($this->form->doSave()) {
                    return $this->redirect('parcellaire_convert_csv', array('parcellaire_id' => $this->parcellaire->_id));
                }
            }
        }
    }

    public function executeParcelleModificationDelete(sfWebRequest $request) {
        if(!$this->getUser()->isAdmin()) {
            throw new sfError403Exception();
        }
        $parcellaire = $this->getRoute()->getParcellaire();
        if ($parcellaire->exist('attribute_modifications') && $parcellaire->attribute_modifications->exist($request->getParameter('parcelle_id')) ) {
            $parcellaire->attribute_modifications->get($request->getParameter('parcelle_id'))->remove($request->getParameter('date'));
            $parcellaire->save();
        }
        return $this->redirect('parcellaire_convert_csv', array('parcellaire_id' => $parcellaire->_id));
    }

    public function executeParcelleModifications(sfWebRequest $request) {
        if(!$this->getUser()->isAdmin()) {
            throw new sfError403Exception();
        }
        $this->parcellaire = $this->getRoute()->getParcellaire();
        $this->etablissement = $this->parcellaire->getEtablissementObject();
    }
}
