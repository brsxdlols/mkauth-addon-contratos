<?php
require $argv[1];
function verify($ok,$name){if(!$ok)throw new RuntimeException($name);}
$modern='$v=new MKAC_VARS("cliente",$login);$html=$v->INSTALLATION_SPECIFIC($html);';
verify(mka_contract_method_from_generator($modern)==='INSTALLATION_SPECIFIC','dynamic entry');
verify(mka_contract_method_from_generator(str_replace('$v->','$other->',$modern))===null,'receiver binding');
verify(mka_contract_method_from_generator(str_replace('($html);','($different);',$modern))===null,'template binding');
verify(mka_contract_method_from_generator(str_replace('"cliente"','"solic"',$modern))===null,'client context');
verify(mka_contract_method_from_generator($modern.$modern)===null,'ambiguous entry');
$legacy='class MKAC_VARS { function LEGACY_DYNAMIC($input){$this->texto=$input;switch($this->tipo){case("cliente"):new MKAC_PROVEDOR();new MKAC_CLIENTE();new MKAC_PLANO();}return $this->texto;} }';
verify(mka_contract_method_from_legacy_class($legacy)==='LEGACY_DYNAMIC','legacy orchestrator');
verify(mka_contract_method_from_legacy_class(str_replace('new MKAC_PLANO','new OtherClass',$legacy))===null,'legacy context');
$names=[];$key='contract_fixture_capture';
$transformed=mka_contract_engine_capture_tokens('function original_codec($x){return $x;}eval(original_codec("class MKAC_VARS {}"));',$names,$key);
eval($transformed);
verify(($GLOBALS[$key]??null)==='class MKAC_VARS {}','capture instead of execution');
verify(!class_exists('MKAC_VARS',false)&&!function_exists('original_codec'),'no native redeclaration');
unset($GLOBALS[$key]);
echo "Contract engine discovery fixtures passed.\n";
