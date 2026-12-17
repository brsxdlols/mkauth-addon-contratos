<?php
require_once __DIR__.'/functions/public_access.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);exit;}
 contratos_public_csrf_check($_POST['csrf']??'');
 $grant=contratos_public_authorization((string)($_POST['bf_selecao']??''));
 if(!hash_equals((string)$grant['uuid'],(string)($_POST['uuid']??'')))throw new DomainException('Seleção inválida.',403);
 $event=(string)($_POST['event']??'');
 if(!in_array($event,array('page_ready','signature_saved','camera_ready','selfie_ready','pdf_started','pdf_ready','upload_started','upload_failed'),true))throw new DomainException('Evento inválido.',400);
 session_write_close();
 $directory=__DIR__.'/logs';if(!is_dir($directory))@mkdir($directory,0770,true);
 $path=$directory.'/signing.log';if(is_link($path))throw new RuntimeException('Invalid log');
 $lock=@fopen($directory.'/.signing.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){http_response_code(503);exit;}
 try{if(is_file($path)&&filesize($path)>2*1024*1024){if(is_file($path.'.2'))@unlink($path.'.2');if(is_file($path.'.1'))@rename($path.'.1',$path.'.2');@rename($path,$path.'.1');}
 $ok=file_put_contents($path,json_encode(array('time'=>date('c'),'event'=>$event)).PHP_EOL,FILE_APPEND)!==false;@chmod($path,0600);
 }finally{flock($lock,LOCK_UN);fclose($lock);}
 echo json_encode(array('status'=>$ok?'success':'error'));
}catch(Throwable $error){contratos_public_error($error,true);}
