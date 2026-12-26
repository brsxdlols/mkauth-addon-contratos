<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require_once __DIR__.'/database/conexao.php';require_once __DIR__.'/functions/installation_selection.php';require_once __DIR__.'/functions/selfie_policy.php';require_once __DIR__.'/functions/assets.php';
if(!defined('CONTRATOS_DIR'))require_once __DIR__.'/config.php';
require_once __DIR__.'/functions/admin_unsigned.php';
$uuid=(string)($_POST['uuid']??($_GET['uuid']??''));$client=contratos_admin_unsigned($conecta,$uuid,CONTRATOS_DIR);
if(empty($_SESSION['contratos_selfie_admin_csrf']))$_SESSION['contratos_selfie_admin_csrf']=bin2hex(random_bytes(32));$csrf=$_SESSION['contratos_selfie_admin_csrf'];
$exception=contratos_selfie_exception($conecta,$uuid);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!is_string($_POST['csrf']??null)||!hash_equals($csrf,$_POST['csrf']))throw new DomainException('Sessão expirada.',403);
 $operator=(string)($_SESSION['MKA_Usuario']??($_SESSION['MM_Usuario']??''));
 if(($_POST['action']??'')==='release'){
  if(!$exception){$s=$conecta->prepare('INSERT INTO addon_contratos_selfie_exceptions(uuid,authorized_by,authorized_at,expires) VALUES(?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 24 HOUR)');$s->bind_param('ss',$uuid,$operator);$s->execute();$s->close();}
 }elseif(($_POST['action']??'')==='revoke'){
  $s=$conecta->prepare('UPDATE addon_contratos_selfie_exceptions SET expires=UTC_TIMESTAMP() WHERE uuid=? AND consumed IS NULL AND expires>UTC_TIMESTAMP()');$s->bind_param('s',$uuid);$s->execute();$s->close();
 }else throw new DomainException('Ação inválida.',400);
 header('Location: liberar_selfie.php?uuid='.rawurlencode($uuid),true,303);exit;
}
session_write_close();function selfieEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Liberação da selfie</title><link rel="stylesheet" href="css/portal.css?v=<?=rawurlencode(contratos_asset_version())?>"><link rel="stylesheet" href="css/login.css?v=<?=rawurlencode(contratos_asset_version())?>"></head><body class="contract-portal"><main class="form-container"><h1>Liberação excepcional da foto</h1><p><?=selfieEscape($client['nome'])?></p><p>Use quando o cliente não conseguir validar o rosto após receber orientação. A foto continuará obrigatória. A liberação vale por 24 horas, somente para este cadastro, e é encerrada após a assinatura. O responsável e a data ficam registrados.</p><p>Estado: <strong><?=$exception?'Detecção de rosto dispensada temporariamente':'Detecção de rosto obrigatória'?></strong></p><form method="post"><input type="hidden" name="csrf" value="<?=selfieEscape($csrf)?>"><input type="hidden" name="uuid" value="<?=selfieEscape($uuid)?>"><button name="action" value="<?=$exception?'revoke':'release'?>"><?=$exception?'Revogar liberação':'Liberar foto sem detecção de rosto'?></button></form><p><a href="index.php?client=<?=rawurlencode($uuid)?>">Voltar ao contrato</a></p></main></body></html>
