<?php

class importOperateursHabilitationsInnovNewTask extends sfBaseTask
{

    private static $activites = [
        '1' => HabilitationClient::ACTIVITE_PRODUCTEUR,
        '3' => HabilitationClient::ACTIVITE_VINIFICATEUR,
        '6' => HabilitationClient::ACTIVITE_CONDITIONNEUR,
        '7' => HabilitationClient::ACTIVITE_NEGOCIANT,
        '8' => HabilitationClient::ACTIVITE_VRAC,
    ];

    private static $statuts = [
        '2' => HabilitationClient::STATUT_HABILITE,
        '3' => HabilitationClient::STATUT_REFUS,
        '4' => HabilitationClient::STATUT_SUSPENDU,
        '5' => HabilitationClient::STATUT_RETRAIT,
    ];

    private static $produits = [
        '30' => 'Gard',
        '31' => 'AOC Duché d’Uzès',
        '32' => 'Cévennes',
        '33' => 'Coteaux du Pont du Gard',
    ];


    protected function configure()
    {
        $this->addArguments(array(
            new sfCommandArgument('dir', sfCommandArgument::REQUIRED, "Répertoire pour l'import"),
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
        $this->importSocieteEtablissement($arguments['dir'].'/operateurs.json');
        $this->importHabilitations($arguments['dir'].'/habilitations.json');
    }

    private function importSocieteEtablissement($operateurs_file)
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
                $s = SocieteClient::getInstance()->find($idSoc);
                echo("Société créée _id:" . $s->_id . ", r:". $o->raisonSociale." s:".$o->siret." id:".$o->id."\n");
            }
            $etablissement = EtablissementClient::getInstance()->createEtablissementFromSociete($s, EtablissementFamilles::FAMILLE_PRODUCTEUR_VINIFICATEUR);
            $etablissement->cvi = $o->cvi;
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
            return;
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
