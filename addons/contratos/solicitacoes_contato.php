<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require_once __DIR__.'/database/conexao.php';require_once __DIR__.'/functions/installation_selection.php';require_once __DIR__.'/functions/assets.php';
$groups=contratos_admin_scope($conecta);
if(empty($_SESSION['contratos_contact_review_csrf']))$_SESSION['contratos_contact_review_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['contratos_contact_review_csrf'];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!is_string($_POST['csrf']??null)||!hash_equals($csrf,$_POST['csrf']))throw new DomainException('Sessão expirada.',403);
 $id=filter_var($_POST['request_id']??null,FILTER_VALIDATE_INT);if(!$id||$id<1)throw new DomainException('Solicitação inválida.',400);
 $s=$conecta->prepare("SELECT document FROM addon_contratos_contact_requests WHERE id=? AND status='pending'");$s->bind_param('i',$id);$s->execute();$item=$s->get_result()->fetch_assoc();$s->close();
 $allowed=false;if($item)foreach(contratos_installations($conecta,$item['document'])as$row)if(contratos_admin_client_allowed($row,$groups))$allowed=true;
 if(!$allowed)throw new DomainException('Solicitação fora do acesso permitido.',403);
 $s=$conecta->prepare("UPDATE addon_contratos_contact_requests SET status='reviewed' WHERE id=? AND status='pending'");$s->bind_param('i',$id);$s->execute();$s->close();
 header('Location: solicitacoes_contato.php',true,303);exit;
}
$cursor=max(0,(int)($_GET['after']??0));$s=$conecta->prepare("SELECT id,document,whatsapp,created FROM addon_contratos_contact_requests WHERE status='pending' AND id>? ORDER BY id LIMIT 100");$s->bind_param('i',$cursor);$s->execute();$result=$s->get_result();$items=array();$last=$cursor;$seen=0;
while($item=$result->fetch_assoc()){$seen++;$last=(int)$item['id'];foreach(contratos_installations($conecta,$item['document'])as$row)if(contratos_admin_client_allowed($row,$groups)){$items[]=$item;break;}}$s->close();session_write_close();
function requestEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Solicitações de contato</title><link rel="stylesheet" href="css/portal.css?v=<?=rawurlencode(contratos_asset_version())?>"></head><body class="contract-portal"><main style="max-width:1000px;margin:24px auto;padding:24px;background:white;border-radius:20px"><h1>Solicitações de WhatsApp confiável</h1><p>O cliente confirmou os quatro últimos dígitos de um contato cadastrado. Isso não comprova posse do telefone novo. Confira a solicitação antes de atualizar o cadastro nativo.</p><a href="index.php">Voltar aos contratos</a>
<?php if(!$items):?><p>Nenhuma solicitação disponível nesta página.</p><?php endif;?>
<?php foreach($items as$item):?><article style="border-bottom:1px solid #ddd;padding:16px"><p>CPF/CNPJ: <?=requestEscape($item['document'])?> · WhatsApp solicitado: <?=requestEscape($item['whatsapp'])?> · <?=requestEscape($item['created'])?> UTC</p><form method="post"><input type="hidden" name="csrf" value="<?=requestEscape($csrf)?>"><input type="hidden" name="request_id" value="<?=(int)$item['id']?>"><button type="submit">Marcar como revisada</button></form></article><?php endforeach;?>
<?php if($seen===100):?><p><a href="?after=<?=$last?>">Próxima página</a></p><?php endif;?></main></body></html>
