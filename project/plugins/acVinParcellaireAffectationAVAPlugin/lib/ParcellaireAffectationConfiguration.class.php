<?php

class ParcellaireAffectationConfiguration extends DeclarationConfiguration {

    private static $_instance = null;

    public static function getInstance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new ParcellaireAffectationConfiguration();
        }
        return self::$_instance;
    }

    public function getCampagneDebutMois() {

        return DRevConfiguration::getInstance()->getCampagneDebutMois();
    }

    public function getModuleName() {
        return 'parcellaireAffectation';
    }

    public function getDateOuvertureConfigName() {

        return 'parcellaire';
    }

    public function getCurrentCampagne() {
        if($this->getCampagneDebutMois() >=  8) {
            return $this->getCampagneManager()->getCurrentNext();
        }

        return parent::getCurrentCampagne();
    }

    public function getCurrentPeriode() {
        if($this->getCampagneDebutMois() >= 8) {
            return $this->getCampagneManager()->getCurrentNextYearPeriode();
        }

        return parent::getCurrentPeriode();
    }
}
