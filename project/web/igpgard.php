<?php


require_once(dirname(__FILE__).'/../config/ProjectConfiguration.class.php');

$configuration = ProjectConfiguration::getApplicationConfiguration('igpgard', 'prod', false);
sfContext::createInstance($configuration)->dispatch();
