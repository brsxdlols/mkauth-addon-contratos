<?php
// Legacy API bookmark uses the same authenticated, bounded catalogue.
$_GET['busca']=$_GET['busca']??($_GET['termo']??'');
require dirname(__DIR__).'/ajax_buscar.php';
