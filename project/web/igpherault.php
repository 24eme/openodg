<?php


require_once(dirname(__FILE__).'/../config/ProjectConfiguration.class.php');

$configuration = ProjectConfiguration::getApplicationConfiguration('igpherault', 'prod', false);
sfContext::createInstance($configuration)->dispatch();
