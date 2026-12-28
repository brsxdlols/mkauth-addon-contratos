<?php
require_once __DIR__.'/installation_selection.php';
require_once __DIR__.'/pdf_render_validation.php';
// BF-CONTRATO-UPLOAD-PROTECTION-v1.7.2: shared with manual attachments.
function contratos_store_signed_pdf($temporaryUpload,$size,$uuid,$base,$history,$move=null,$exceptions=array()) {
    clearstatcache(true,$temporaryUpload);
    if(!contratos_uuid_valid($uuid)||$size<1000||$size>40*1024*1024||!is_file($temporaryUpload)||filesize($temporaryUpload)!==$size)throw new DomainException('Arquivo vazio, incompleto ou acima do limite.',422);
    if(file_get_contents($temporaryUpload,false,null,0,5)!=='%PDF-')throw new DomainException('O arquivo recebido não é um PDF válido.',415);
    $pdf=file_get_contents($temporaryUpload);
    if(!preg_match('/^%PDF-[12]\.[0-9]/',$pdf)||!preg_match('/\/Type\s*\/Page\b/',$pdf)||!preg_match('/\/Type\s*\/Catalog\b/',$pdf)||strpos(substr($pdf,-2048),'%%EOF')===false||!preg_match('/startxref\s+[0-9]+/',$pdf))throw new DomainException('O PDF recebido está incompleto ou inválido.',422);
    unset($pdf);
    if(contratos_pdf_is_blank($temporaryUpload))throw new DomainException('O PDF recebido contém somente páginas em branco. Tente novamente.',422);
    $root=realpath($base);if(!$root||!is_dir($root))throw new RuntimeException('Storage unavailable');
    $directory=$root.'/'.$uuid;
    if(is_link($directory))throw new RuntimeException('Storage symlink refused');
    if(!is_dir($directory)){
        $created=@mkdir($directory,0770);
        clearstatcache(true,$directory);
        // Another request can create the same directory before taking the shared lock.
        if(!$created&&!is_dir($directory))throw new RuntimeException('Storage directory unavailable');
    }
    if(is_link($directory))throw new RuntimeException('Storage symlink refused');
    if(dirname(realpath($directory))!==$root)throw new RuntimeException('Invalid storage boundary');
    $lockPath=$directory.'/.anexo.lock';
    if(is_link($lockPath))throw new RuntimeException('Storage lock symlink refused');
    $lock=@fopen($lockPath,'c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);throw new DomainException('Outro envio está em andamento. Tente novamente.',503);}
    $temporary=null;$published=false;$intentOwned=false;$pending=$directory.'/.contrato-history-pending.php';
    try {
        clearstatcache();
        if(contratos_existing_documents($root,$uuid))throw new DomainException('Este cadastro já possui contrato. O documento anterior foi preservado.',409);
        if(file_exists($pending)||is_link($pending))throw new DomainException('Há um envio pendente de revisão pelo provedor.',409);
        $temporary=$directory.'/.contrato-upload-'.bin2hex(random_bytes(16)).'.tmp';
        $mover=$move?:function($from,$to){return move_uploaded_file($from,$to);};
        if(!$mover($temporaryUpload,$temporary)||!is_file($temporary)||filesize($temporary)!==$size)throw new RuntimeException('PDF staging failed');
        @chmod($temporary,0664);
        $record=array('schema'=>1,'exceptions'=>$exceptions,'operation'=>'digital_signature_received','uuid'=>$uuid,'received_at'=>date('c'),'bytes'=>$size,'sha256'=>hash_file('sha256',$temporary));
        $fh=@fopen($pending,'x');if(!$fh)throw new RuntimeException('Recovery intent unavailable');$intentOwned=true;
        $payload="<?php http_response_code(404);exit; ?>\n".json_encode($record);
        try {if(fwrite($fh,$payload)!==strlen($payload)||!fflush($fh))throw new RuntimeException('Recovery intent write failed');if(function_exists('fsync')&&!fsync($fh))throw new RuntimeException('Recovery intent sync failed');}finally{fclose($fh);}
        @chmod($pending,0600);
        $verified=$temporary.'.verified';if(!rename($temporary,$verified))throw new RuntimeException('Verified staging failed');$temporary=$verified;
        // Atomic no-replace publication also protects against uncoordinated writers.
        $target=$directory.'/contrato_'.$uuid.'.pdf';
        if(!@link($temporary,$target))throw new RuntimeException('Atomic no-replace publication failed');
        $published=true;@unlink($temporary);$temporary=null;
        if(!$history())throw new RuntimeException('Contract history pending review');
        @unlink($pending);
        return array('path'=>$target,'size'=>$size,'sha256'=>$record['sha256']);
    } finally {
        if($temporary&&is_file($temporary))@unlink($temporary);
        if(!$published&&$intentOwned&&is_file($pending))@unlink($pending);
        flock($lock,LOCK_UN);fclose($lock);
    }
}
