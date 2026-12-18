<?php
class ControleParcelle extends BaseControleParcelle
{
    private static $parcellaires_manquants = [];
    private static $parcellaires_irrigues = [];
    private static $parcellaires_irrigables = [];
    private static $parcellaires_affectations = [];

    public function  getData() {

        $data = parent::getData();
        if ($this->getDocument()->isDump()) {
            $data->geojson = $this->getGeoJson();
            $data->kml_placemark = $this->getKMLPlacemark();
            $data->pourcentageManquant = $this->getInfoManquant();
            $data->irrigation = $this->getInfoIrrigation();
            $data->irrigation['date_irrigation'] = $this->getInfoIrrigue();
            $data->affectation = $this->getInfoAffectation();
            $data->needs_to_be_saved = false;
            if ($this->isParcelleUpToDate()) {
                $data->has_probleme_ecart_pieds = $this->getParcelleFromParcellaire()->hasProblemEcartPieds();
                $data->isOutOfDate = false;
            } else {
                $data->has_probleme_ecart_pieds = null;
                $data->isOutOfDate = true;
            }
        }
        return $data;
    }

    public function isParcelleUpToDate()
    {
        return $this->getParcellaire()->parcelles->exist($this->parcelle_id);
    }

    public function getParcelleFromParcellaire()
    {
        return $this->getParcellaire()->parcelles[$this->parcelle_id];
    }

    public function getKMLPlacemark() {
        $feat_str = $this->getGeoJson();
        $geojson = json_decode($feat_str);
        $feat_obj = GeoPHP::load($geojson, 'geojson');
        if (!isset($geojson->properties) || !$geojson->properties || isset($geojson->properties->error)) {
            return;
        }
        $kml = '<Placemark>';
        $kml .= '<name>'.$geojson->properties->commune. ' - ' .$geojson->properties->section. ' ' . $geojson->properties->numero.'</name>';
        $kml .= '<description><![CDATA[';
        foreach ($geojson->properties->parcellaires as $key => $parcellaire_detail) {
            if ($_SERVER['SERVER_PORT'] == 443) {
                $url = 'https';
            }else{
                $url = 'http';
            }
            $url .= '://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'].'#/'.$this->getDocument()->_id.'/parcelle/'.$this->getKey();
            $kml .= '<p><a href="'.$url.'">Controle la parcelle '.$this->getKey().'</a></p>';
            foreach (["Commune","Lieu dit","Produit","Cepage","Superficie"] as $prop) {
                if ($prop == "Lieu dit" && ! (isset($parcellaire_detail->{$prop}) && $parcellaire_detail->{$prop})) {
                    continue;
                }
                if (isset($parcellaire_detail->{$prop})) {
                    $kml .= '<p>' . $prop . ' : ' . $parcellaire_detail->{$prop} . '</p>';
                }
            }
            $kml .= "<p>-----------------</p>";
        }
        $kml .= ']]></description>';
        $kml .= '<styleUrl>#parcelle-style</styleUrl>';
        $kml .= $feat_obj->out('kml');
        $kml .= '</Placemark>';
        return $kml;
    }

    public function getInfoManquant()
    {
        if (array_key_exists($this->getDocument()->identifiant, self::$parcellaires_manquants) === false) {
            $manquant = ParcellaireManquantClient::getInstance()->getLast($this->getDocument()->identifiant);
            self::$parcellaires_manquants[$this->getDocument()->identifiant] = $manquant;
        }

        return self::$parcellaires_manquants[$this->getDocument()->identifiant]
                ? self::$parcellaires_manquants[$this->getDocument()->identifiant]->getPourcentageFromParcelleId($this->parcelle_id)
                : 0;
    }

    public function getInfoIrrigation()
    {
        if (array_key_exists($this->getDocument()->identifiant, self::$parcellaires_irrigables) === false) {
            $irrigable = ParcellaireIrrigableClient::getInstance()->getLast($this->getDocument()->identifiant);
            self::$parcellaires_irrigables[$this->getDocument()->identifiant] = $irrigable;
        }

        return self::$parcellaires_irrigables[$this->getDocument()->identifiant]
                ? self::$parcellaires_irrigables[$this->getDocument()->identifiant]->getInfoFromParcelleId($this->parcelle_id)
                : ['materiel' => '', 'ressource' => ''];
    }

    public function getInfoIrrigue()
    {
        if (array_key_exists($this->getDocument()->identifiant, self::$parcellaires_irrigues) === false) {
            $irrigue = ParcellaireIrrigueClient::getInstance()->getLast($this->getDocument()->identifiant);
            self::$parcellaires_irrigues[$this->getDocument()->identifiant] = $irrigue;
        }

        return self::$parcellaires_irrigues[$this->getDocument()->identifiant]
                ? date("d/m/Y", strtotime(self::$parcellaires_irrigues[$this->getDocument()->identifiant]->getDateIrrigationFromParcelleId($this->parcelle_id)))
                : null;
    }

    public function getInfoAffectation()
    {
        if (array_key_exists($this->getDocument()->identifiant, self::$parcellaires_affectations) === false) {
            self::$parcellaires_affectations[$this->getDocument()->identifiant] = ParcellaireAffectationClient::getInstance()->getLast($this->getDocument()->identifiant);
        }

        $a = self::$parcellaires_affectations[$this->getDocument()->identifiant];
        $res = ($a) ? $a->getInfoFromParcelleId($this->parcelle_id) : [];
        if (isset($res['affectation_date'])) {
            $res['affectation_date'] = date("d/m/Y", strtotime($res['affectation_date']));
        }
        return $res;
    }

    public function getInfoPdf()
    {
        return 'Parcelle ' . $this->commune . ' - ' . $this->section . $this->numero_parcelle . ' - ' . $this->cepage . ' - ' . $this->campagne_plantation . ' - ' . $this->superficie . ' ha';
    }

    public function getParcellaire()
    {
        return $this->getDocument()->getParcellaire();
    }

    public function needsUpdateNoeudControle()
    {
        $pointsDeControle = ControleConfiguration::getInstance()->getAllPointsDeControle($this->getDocument()->type_produit);
        foreach ($pointsDeControle as $idPoint => $dataPoint) {
            if (! $this->controle->points->exist($idPoint)) {
                return true;
            }
            foreach ($dataPoint['constats'] as $idConstat => $dataConstat) {
                if (! $this->controle->points[$idPoint]->constats->exist($idConstat)) {
                    return true;
                }
            }
        }
        return false;
    }

    public function updateNoeudControle()
    {
        $pointsDeControle = ControleConfiguration::getInstance()->getAllPointsDeControle($this->getDocument()->type_produit);
        foreach ($pointsDeControle as $idPoint => $dataPoint) {
            if (! $this->controle->points->exist($idPoint)) {
                $this->controle->points->add($idPoint, array('libelle' => $dataPoint['libelle']));
            }
            foreach ($dataPoint['constats'] as $idConstat => $dataConstat) {
                if (! $this->controle->points[$idPoint]->constats->exist($idConstat)) {
                    $this->controle->points[$idPoint]->constats->add($idConstat, array('libelle' => $dataConstat['libelle'], 'observations' => null, 'non_conforme' => false));
                }
            }
        }
    }
}
