<?php
require_once __DIR__.'/functions/public_access.php';
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')throw new DomainException('Método não permitido.',405);
 contratos_public_csrf_check($_POST['csrf']??'');$token=(string)($_POST['bf_selecao']??'');contratos_public_authorization($token);
 require __DIR__.'/database/conexao.php';$row=contratos_public_selected_row($conecta,$token,CONTRATOS_DIR);
 contratos_contact_attempt($conecta,$_SESSION['contratos_public_document'],'selfie');
 require_once __DIR__.'/functions/selfie_policy.php';require_once __DIR__.'/functions/selfie_face.php';
 $last=(float)($_SESSION['contratos_selfie_last']??0);if(microtime(true)-$last<2)throw new DomainException('Aguarde um instante antes de tirar outra foto.',429);$_SESSION['contratos_selfie_last']=microtime(true);
 $file=$_FILES['selfie']??array();
 if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name'])||($file['size']??0)>2097152)throw new DomainException('Não foi possível enviar a selfie. Tente novamente ou fale com o provedor.',422);
 $bytes=file_get_contents($file['tmp_name']);$exception=contratos_selfie_exception($conecta,$row['uuid_cliente']);
 // Even an exception requires a decodable photo; it skips only face detection.
 $info=@getimagesizefromstring($bytes);
 if(!$info||!in_array($info[2],array(IMAGETYPE_JPEG,IMAGETYPE_PNG),true)||$info[0]*$info[1]>12000000)throw new DomainException('Foto inválida. Tire uma nova foto.',422);
 if($exception){$decoded=@imagecreatefromstring($bytes);if(!$decoded)throw new DomainException('Foto inválida. Tire uma nova foto.',422);imagedestroy($decoded);}
 if(!$exception&&!contratos_selfie_has_face($bytes)){
  throw new DomainException('Nenhum rosto foi identificado. Melhore a iluminação, deixe seu rosto visível e tire outra foto.',422);
 }
 $proof=bin2hex(random_bytes(32));$_SESSION['contratos_selfie_proofs'][$token]=array('token'=>$proof,'hash'=>hash('sha256',$bytes),'expires'=>time()+600,'exception'=>$exception);
 session_write_close();header('Content-Type: application/json; charset=utf-8');echo json_encode(array('status'=>'success','proof'=>$proof,'exception'=>(bool)$exception));
}catch(Throwable $error){
 if($error instanceof DomainException&&$error->getCode()===422){$_SESSION['contratos_selfie_failures']=(int)($_SESSION['contratos_selfie_failures']??0)+1;if($_SESSION['contratos_selfie_failures']>=3)$error=new DomainException('Não conseguimos validar sua foto. Entre em contato com o provedor para receber ajuda ou solicitar uma liberação.',422);}
 elseif(!($error instanceof DomainException)){error_log('[contratos] selfie validation unavailable: '.get_class($error));$error=new DomainException('Não foi possível validar a foto. Entre em contato com o provedor.',422);}
 contratos_public_error($error,true);
}
