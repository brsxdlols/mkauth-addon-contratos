<?php
require __DIR__.'/../addons/contratos/functions/document_upload.php';
$root=sys_get_temp_dir().'/contracts-upload-'.bin2hex(random_bytes(8));mkdir($root,0700);
function assertUpload($condition,$label){if(!$condition)throw new RuntimeException($label);}
function pdfFixture($path){
 $content="BT /F1 12 Tf 30 80 Td (Fixture contract - signature and selfie placeholder) Tj ET\n%".str_repeat(' fixture',200);
 $objects=array('<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>','<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 150] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',"<< /Length ".strlen($content)." >>\nstream\n".$content."\nendstream");
 $pdf="%PDF-1.4\n";$offsets=array(0);foreach($objects as$i=>$object){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 6\n0000000000 65535 f \n";foreach(array_slice($offsets,1)as$offset)$pdf.=sprintf('%010d 00000 n ',$offset)."\n";$pdf.="trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";file_put_contents($path,$pdf);return strlen($pdf);
}
$move=function($a,$b){return rename($a,$b);};$calls=0;$history=function()use(&$calls){$calls++;return true;};
try{
 $temp=$root.'/input.pdf';$size=pdfFixture($temp);$hash=hash_file('sha256',$temp);
 $saved=contratos_store_signed_pdf($temp,$size,'selected-installation',$root,$history,$move);assertUpload($calls===1&&hash_file('sha256',$saved['path'])===$hash,'Exact received bytes and one history');
 foreach(array('pdf','jpg','png','JPEG')as$ext){$uuid='existing-'.$ext;mkdir($root.'/'.$uuid);$existing=$root.'/'.$uuid.'/contrato_original.'.$ext;file_put_contents($existing,'original bytes');$size=pdfFixture($temp);try{contratos_store_signed_pdf($temp,$size,$uuid,$root,$history,$move);throw new RuntimeException('Overwrite accepted');}catch(DomainException $e){assertUpload($e->getCode()===409,'Conflict status');}assertUpload(file_get_contents($existing)==='original bytes','Original document retained');}
 $uuid='shared-lock';mkdir($root.'/'.$uuid);$held=fopen($root.'/'.$uuid.'/.anexo.lock','c');flock($held,LOCK_EX);$size=pdfFixture($temp);
 try{contratos_store_signed_pdf($temp,$size,$uuid,$root,$history,$move);throw new RuntimeException('Concurrent signature accepted');}catch(DomainException $e){assertUpload($e->getCode()===503,'Concurrent/manual lock refusal');}flock($held,LOCK_UN);fclose($held);
 $size=pdfFixture($temp);try{contratos_store_signed_pdf($temp,$size,'history-failure',$root,function(){return false;},$move);throw new RuntimeException('False history success');}catch(RuntimeException $e){assertUpload($e->getMessage()==='Contract history pending review','History failure classified');}
 $pending=$root.'/history-failure/.contrato-history-pending.php';assertUpload(is_file($pending)&&is_file($root.'/history-failure/contrato_history-failure.pdf'),'PDF and recovery evidence retained');$before=file_get_contents($pending);$size=pdfFixture($temp);
 try{contratos_store_signed_pdf($temp,$size,'history-failure',$root,$history,$move);}catch(DomainException $e){}assertUpload(file_get_contents($pending)===$before,'Retry must preserve previous recovery evidence');
 $size=pdfFixture($temp);try{contratos_store_signed_pdf($temp,$size,'disk-failure',$root,$history,function(){return false;});throw new RuntimeException('False disk success');}catch(RuntimeException $e){}assertUpload(!is_file($root.'/disk-failure/contrato_disk-failure.pdf'),'Write failure did not publish');
 file_put_contents($temp,str_repeat('invalid',200));try{contratos_store_signed_pdf($temp,filesize($temp),'invalid-pdf',$root,$history,$move);throw new RuntimeException('Invalid PDF accepted');}catch(DomainException $e){assertUpload($e->getCode()===415,'Invalid format refused');}
 file_put_contents($temp,'%PDF-1.4'.str_repeat(' malformed',200));clearstatcache();try{contratos_store_signed_pdf($temp,filesize($temp),'malformed-pdf',$root,$history,$move);throw new RuntimeException('Malformed PDF accepted');}catch(DomainException $e){assertUpload($e->getCode()===422,'Malformed document refused');}
 $sparse=fopen($temp,'wb');ftruncate($sparse,41*1024*1024);fclose($sparse);clearstatcache();try{contratos_store_signed_pdf($temp,filesize($temp),'oversize',$root,$history,$move);throw new RuntimeException('Oversized PDF accepted');}catch(DomainException $e){assertUpload($e->getCode()===422,'Oversized file refused before reading payload');}
 echo "PASS atomic exact-byte PDF, all existing formats, shared upload/manual lock, failed history evidence, retry preservation, disk failure and malformed PDF\n";
}finally{
 $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as$p){if($p->isDir())rmdir($p->getPathname());else unlink($p->getPathname());}rmdir($root);
}
