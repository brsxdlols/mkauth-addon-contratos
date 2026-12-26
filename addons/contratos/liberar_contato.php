<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require_once __DIR__.'/database/conexao.php';if(!defined('CONTRATOS_DIR'))require_once __DIR__.'/config.php';
require_once __DIR__.'/functions/installation_selection.php';require_once __DIR__.'/functions/admin_unsigned.php';require_once __DIR__.'/functions/contact_exception.php';require_once __DIR__.'/functions/assets.php';
$uuid=(string)($_POST['uuid']??($_GET['uuid']??''));$client=contratos_admin_unsigned($conecta,$uuid,CONTRATOS_DIR);
if(empty($_SESSION['contratos_contact_admin_csrf']))$_SESSION['contratos_contact_admin_csrf']=bin2hex(random_bytes(32));$csrf=$_SESSION['contratos_contact_admin_csrf'];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!is_string($_POST['csrf']??null)||!hash_equals($csrf,$_POST['csrf']))throw new DomainException('Sessão expirada.',403);
 $operator=(string)($_SESSION['MKA_Usuario']??($_SESSION['MM_Usuario']??''));$action=$_POST['action']??'';
 if(!in_array($action,array('release','revoke'),true))throw new DomainException('Ação inválida.',400);
 if(!$conecta->begin_transaction())throw new RuntimeException('Contact release transaction unavailable');try{
  $s=$conecta->prepare('UPDATE addon_contratos_contact_exceptions SET revoked=UTC_TIMESTAMP(),revoked_by=? WHERE uuid=? AND consumed IS NULL AND revoked IS NULL');$s->bind_param('ss',$operator,$uuid);if(!$s->execute())throw new RuntimeException('Revoke failed');$s->close();unset($_SESSION['contratos_contact_links'][$uuid]);
  if($action==='release'){
   $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
   $s=$conecta->prepare('INSERT INTO addon_contratos_contact_exceptions(uuid,token_hash,authorized_by,authorized_at,expires) VALUES(?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 24 HOUR)');$s->bind_param('sss',$uuid,$hash,$operator);if(!$s->execute())throw new RuntimeException('Contact release failed');$s->close();$_SESSION['contratos_contact_links'][$uuid]='acesso_assistido.php?t='.$token;
  }
  if(!$conecta->commit())throw new RuntimeException('Contact release commit failed');
 }catch(Throwable$error){$conecta->rollback();unset($_SESSION['contratos_contact_links'][$uuid]);throw $error;}
 header('Location: liberar_contato.php?uuid='.rawurlencode($uuid),true,303);exit;
}
$link=$_SESSION['contratos_contact_links'][$uuid]??'';session_write_close();function contactAdminEscape($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Liberação de contato</title><link rel="stylesheet" href="css/portal.css?v=<?=rawurlencode(contratos_asset_version())?>"><link rel="stylesheet" href="css/login.css?v=<?=rawurlencode(contratos_asset_version())?>"></head><body class="contract-portal"><main class="form-container"><h1>Assinatura sem validar contato</h1><p><?=contactAdminEscape($client['nome'])?></p><p>Confirme a identidade do cliente pelo seu atendimento antes de liberar. O link privado vale por 24 horas somente para este cadastro e é encerrado após a assinatura. A foto e a assinatura continuam obrigatórias.</p>
<?php if($link):?><div class="support-channels"><strong>Link gerado</strong><p>Copie o endereço do link abaixo e envie ao cliente pelo seu atendimento. Não compartilhe publicamente.</p><a href="<?=contactAdminEscape($link)?>" target="_blank" rel="noopener noreferrer">Abrir assinatura liberada — copiar endereço deste link</a></div><?php endif;?>
<form method="post"><input type="hidden" name="csrf" value="<?=contactAdminEscape($csrf)?>"><input type="hidden" name="uuid" value="<?=contactAdminEscape($uuid)?>"><button name="action" value="release">Gerar novo link sem validar contato</button><button name="action" value="revoke">Revogar liberação de contato</button></form><p><a href="index.php?client=<?=rawurlencode($uuid)?>">Voltar ao contrato</a></p></main></body></html>
