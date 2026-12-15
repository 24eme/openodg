<?php

class importOperateursHabilitationsInnovNewTask extends sfBaseTask
{

    private static $activites = [
        '1' => HabilitationClient::ACTIVITE_PRODUCTEUR,
        '2' => HabilitationClient::ACTIVITE_PRODUCTEUR_MOUTS,
        '3' => HabilitationClient::ACTIVITE_VINIFICATEUR,
        '4' => HabilitationClient::ACTIVITE_ELABORATEUR,
        '5' => HabilitationClient::ACTIVITE_ELEVEUR,
        '6' => HabilitationClient::ACTIVITE_CONDITIONNEUR,
        '7' => HabilitationClient::ACTIVITE_NEGOCIANT,
        '8' => HabilitationClient::ACTIVITE_VRAC,
    ];

    private static $statuts = [
        '1' => HabilitationClient::STATUT_ATTENTE_HABILITATION,
        '2' => HabilitationClient::STATUT_HABILITE,
        '3' => HabilitationClient::STATUT_REFUS,
        '4' => HabilitationClient::STATUT_SUSPENDU,
        '5' => HabilitationClient::STATUT_RETRAIT,
    ];

    private static $produits = [
        "2" => "Pays d'Hérault",
        "3" => "MC Val de Montferrand",
        "4" => "MC Mont Baudile",
        "5" => "MC Monts de la Grage",
        "6" => "MC Côtes du Ceressou",
        "7" => "MC Bérange",
        "8" => "MC Pays de Bessan",
        "9" => "MC Bénovie",
        "10" => "MC Pays de Cassan",
        "11" => "MC Pays de Caux",
        "12" => "MC Cessenon",
        "13" => "MC Collines de la Moure",
        "14" => "MC Coteaux de Bessilles",
        "15" => "Coteaux d’Enserune",
        "16" => "MC Coteaux de Fontcaude",
        "17" => "MC Coteaux de Laurens",
        "18" => "Coteaux de Béziers",
        "19" => "MC Coteaux de Murviel",
        "20" => "MC Coteaux du Salagou",
        "21" => "MC Côtes du Brian",
        "22" => "Côtes de Thau",
        "23" => "Côtes de Thongue",
        "24" => "Saint-Guilhem-le-Désert",
        "25" => "Haute Vallée de l’Orb",
        "26" => "Vicomté d’Aumelas",
        "27" => "MC Cap d'Agde",
        "28" => "MC Cité d'Aniane",
        "29" => "MC Vallée Dorée",
        '30' => 'certifications/IGP/genres/TRANQ/appellations/GRD',//'Gard',
        '31' => 'AOC Duché d’Uzès',
        '32' => 'certifications/IGP/genres/TRANQ/appellations/CVN',//'Cévennes',
        '33' => 'certifications/IGP/genres/TRANQ/appellations/PDG',//'Coteaux du Pont du Gard',
    ];


    protected function configure()
    {
        $this->addArguments(array(
            new sfCommandArgument('dir', sfCommandArgument::REQUIRED, "Répertoire pour l'import"),
            new sfCommandArgument('region', sfCommandArgument::REQUIRED, "Région"),
        ));

        $this->addOptions(array(
            new sfCommandOption('application', null, sfCommandOption::PARAMETER_REQUIRED, 'The application name'),
            new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'dev'),
            new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'default'),
        ));

        $this->namespace = 'import';
        $this->name = 'operateur-habilitation-innovnew';
        $this->briefDescription = 'Import des opérateurs et habilitations innov nouvelle version (via les jsons)';
        $this->detailedDescription = <<<EOF
EOF;
    }

    protected function execute($arguments = array(), $options = array())
    {
        // initialize the database connection
        $databaseManager = new sfDatabaseManager($this->configuration);$this->configuration->loadMultiDatabases(null, $databaseManager);
        $connection = $databaseManager->getDatabase($options['connection'])->getConnection();

        $this->operateurs = array();
        $this->importSocieteEtablissement($arguments['dir'].'/operateurs.json', $arguments['region']);
        $this->importHabilitations($arguments['dir'].'/habilitations.json');
    }

    private function importSocieteEtablissement($operateurs_file, $region)
    {
        $operateurs_json = file_get_contents($operateurs_file);
        $operateurs_data = json_decode($operateurs_json);
        foreach($operateurs_data as $o) {
            if (!isset($o->adresse)) {
                continue;
            }
            $o->raisonSociale = preg_replace('/ *[\n\r]+ */', ' - ', $o->raisonSociale);
            $o->raisonSociale = preg_replace('/ - $/', '', $o->raisonSociale);
            $e = EtablissementClient::getInstance()->findByCvi($o->cvi);
            if ($e) {
                $this->operateurs[$o->id] = $e;
                echo("Etablissement existe " . $e->_id . ", ". $o->cvi." ".$o->siret." ".$o->id."\n");
                continue;
            }
            $idSoc = SocieteClient::getInstance()->getId(sprintf(SocieteClient::getInstance()->getSocieteFormatIdentifiant(), $o->id));
            $s = SocieteClient::getInstance()->find($idSoc);
            $is_new_societe = false;
            if (!$s) {
                $societe = SocieteClient::getInstance()->createSociete($o->raisonSociale, SocieteClient::TYPE_OPERATEUR, $o->id);
                $societe->statut = SocieteClient::STATUT_ACTIF;
                $societe->siege->adresse = $o->adresse;
                $societe->siege->code_postal = $o->codePostal;
                $societe->siege->commune = $o->ville;
                $has_fixe = false;
                $tels = [];
                if (isset($o->telephoneFixe)) {
                    $tels[] = $o->telephoneFixe;
                }
                if (isset($o->fax)) {
                    $tels[] = $o->fax;
                }
                foreach($tels as $tel) {
                    if (!$tel) {
                        continue;
                    }
                    if (strpos($tel, '06') !== false || strpos($tel, '07') !== false) {
                        $societe->telephone_mobile = $tel;
                    } else {
                        if (!$has_fixe) {
                            $societe->telephone_bureau = $tel;
                            $has_fixe = true;
                        }else{
                            $societe->telephone_perso = $tel;
                        }

                    }
                }
                $societe->siret = str_replace(" ", "", $o->siret);
                $societe->email = $o->email;
                $societe->save();
                $is_new_societe = true;
                $s = SocieteClient::getInstance()->find($idSoc);
                echo("Société créée _id:" . $s->_id . ", r:". $o->raisonSociale." s:".$o->siret." id:".$o->id."\n");
            }
            $etablissement = EtablissementClient::getInstance()->createEtablissementFromSociete($s, EtablissementFamilles::FAMILLE_PRODUCTEUR_VINIFICATEUR);
            $etablissement->cvi = $o->cvi;
            $etablissement->region = $region;
            if ($is_new_societe) {
                $s->pushAdresseTo($etablissement);
                $s->pushContactTo($etablissement);
            }else{
                $etablissement->siege->adresse = $o->adresse;
                $etablissement->siege->code_postal = $o->codePostal;
                $etablissement->siege->commune = $o->ville;
                $tels = [];
                if (isset($o->telephoneFixe)) {
                    $tels[] = $o->telephoneFixe;
                }
                if (isset($o->fax)) {
                    $tels[] = $o->fax;
                }
                foreach($tels as $tel) {
                    if (!$tel) {
                        continue;
                    }
                    if (strpos($tel, '06') !== false || strpos($tel, '07') !== false) {
                        $etablissement->telephone_mobile = $tel;
                    } else {
                        if (!$has_fixe) {
                            $etablissement->telephone_bureau = $tel;
                            $has_fixe = true;
                        }else{
                            $etablissement->telephone_perso = $tel;
                        }

                    }
                }
            }
            $etablissement->save();
            $e = EtablissementClient::getInstance()->findByCvi($o->cvi);
            if(!$e) {
                $e = EtablissementClient::getInstance()->find('ETABLISSEMENT-'.$s->identifiant.'01');
            }
            $this->operateurs[$o->id] = $e;
            echo("Etablissement créée " . $e->_id . ", ". $o->raisonSociale." ".$o->cvi." ".$o->id."\n");

            if (isset($o->prenom) && $o->prenom) {
                $contact = CompteClient::getInstance()->createCompteInterlocuteurFromSociete($s);
                $contact->nom = $o->nom;
                $contact->prenom = $o->prenom;
                $contact->fonction = 'Responsable';
                $contact->save();
                echo("Contact créée " . $contact->_id . ", ".$o->prenom." ".$o->nom." ".$o->cvi." ".$o->id."\n");
            }
        }
    }

    private function importHabilitations($habilitations_file)
    {
        $habilitations_json = file_get_contents($habilitations_file);
        $habilitations_data = json_decode($habilitations_json);
        foreach($habilitations_data as $h) {
            $e = $this->operateurs[$h->idOperateur];
            if (!$e) {
                echo "Etablissement ".$h->idOperateur." Non trouvé\n";
                continue;
            }
            $produit = self::$produits[$h->idCahier];
            $activite = self::$activites[$h->idActivite];

            foreach(array_reverse($h->historiquesStatut) as $hist) {
            }
            return;
        }
    }

}
