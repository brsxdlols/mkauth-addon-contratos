<?php
require_once __DIR__.'/installation_selection.php';
require_once __DIR__.'/legacy_suite_documents.php';
function contratos_document_file($db,$uuid,$base) {
    if(!contratos_uuid_valid($uuid))throw new DomainException('Cliente inválido.',400);
    $files=contratos_existing_documents($base,$uuid);
    usort($files,function($a,$b){$cmp=filemtime($b)-filemtime($a);return $cmp?:strcmp($a,$b);});
    $file=$files?$files[0]:null;
    if(!$file){$legacy=contratos_legacy_documents($db);if(isset($legacy[$uuid]))$file=dirname(__DIR__,4).'/contract-uploads/'.$legacy[$uuid]['storage_name'];}
    if(!$file||is_link($file)||!is_file($file)||!is_readable($file))throw new DomainException('Nenhum documento disponível para esta instalação.',404);
    $extension=strtolower(pathinfo($file,PATHINFO_EXTENSION));$types=array('pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png');
    if(!isset($types[$extension]))throw new DomainException('Formato de documento indisponível.',404);
    return array('path'=>$file,'mime'=>$types[$extension],'filename'=>'contrato_'.$uuid.'.'.$extension);
}
