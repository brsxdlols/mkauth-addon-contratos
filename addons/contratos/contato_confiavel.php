<?php
require_once __DIR__.'/functions/public_access.php';
try{
 contratos_public_start();require __DIR__.'/database/conexao.php';
 $document=$_SESSION['contratos_public_document']??'';
 contratos_contact_require(contratos_contact_rows($conecta,$document),$conecta);
 if(!empty($_SESSION['contratos_contact_proof']['exception'])){session_write_close();header('Location: escolher_instalacao.php',true,303);exit;}
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  contratos_public_csrf_check($_POST['csrf']??'');
  if(($_POST['action']??'')==='request'){
   $number=preg_replace('/[^0-9]/','',is_string($_POST['whatsapp']??null)?$_POST['whatsapp']:'');
   if(strlen($number)>11&&substr($number,0,2)==='55')$number=substr($number,2);
   if(!in_array(strlen($number),array(10,11),true)||preg_match('/^(\d)\1+$/D',$number))throw new DomainException('Informe o WhatsApp com DDD.',422);
   $hash=$_SESSION['contratos_contact_proof']['contact'];
   $s=$conecta->prepare('SELECT COUNT(*) AS total FROM addon_contratos_contact_requests WHERE document=? AND created>UTC_TIMESTAMP()-INTERVAL 1 DAY');$s->bind_param('s',$document);$s->execute();$total=(int)$s->get_result()->fetch_assoc()['total'];$s->close();
   if($total>=3)throw new DomainException('Você já enviou solicitações de contato. Aguarde a revisão do provedor.',429);
   $s=$conecta->prepare("INSERT IGNORE INTO addon_contratos_contact_requests(document,whatsapp,verified_contact_hash,created) VALUES(?,?,?,UTC_TIMESTAMP())");$s->bind_param('sss',$document,$number,$hash);if(!$s->execute())throw new RuntimeException('Contact request unavailable');$s->close();
   $_SESSION['contratos_contact_request_saved']=true;
  }
  session_write_close();header('Location: escolher_instalacao.php',true,303);exit;
 }
 $csrf=$_SESSION['contratos_public_csrf'];session_write_close();
}catch(Throwable $error){contratos_public_error($error);}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>WhatsApp confiável</title><link rel="stylesheet" href="css/portal.css?v=<?=rawurlencode(contratos_asset_version())?>"><link rel="stylesheet" href="css/login.css?v=<?=rawurlencode(contratos_asset_version())?>"></head><body class="contract-portal"><main class="form-container"><img class="provider-logo" src="/mkfiles/logo.jpg" alt="Provedor"><h1>Seu WhatsApp confiável</h1><p>Deseja informar um contato para o provedor revisar? A solicitação não altera seu cadastro automaticamente.</p><form method="post"><input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf,ENT_QUOTES,'UTF-8')?>"><label for="whatsapp">WhatsApp com DDD</label><input id="whatsapp" name="whatsapp" type="tel" autocomplete="tel" maxlength="24" required><button name="action" value="request">Enviar solicitação ao provedor</button></form><form method="post"><input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf,ENT_QUOTES,'UTF-8')?>"><button name="action" value="skip">Continuar sem informar</button></form></main></body></html>
