<?php
require_once __DIR__.'/functions/public_access.php';
try{
 $token=$_GET['t']??'';if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new DomainException('Link indisponível. Solicite um novo link ao provedor.',403);
 require __DIR__.'/database/conexao.php';$hash=hash('sha256',$token);
 $s=$conecta->prepare('SELECT e.id,e.uuid,c.cpf_cnpj,TIMESTAMPDIFF(SECOND,UTC_TIMESTAMP(),e.expires) AS remaining FROM addon_contratos_contact_exceptions e JOIN sis_cliente c ON c.uuid_cliente=e.uuid WHERE e.token_hash=? AND e.expires>UTC_TIMESTAMP() AND e.consumed IS NULL AND e.revoked IS NULL LIMIT 1');$s->bind_param('s',$hash);$s->execute();$access=$s->get_result()->fetch_assoc();$s->close();
 if(!$access)throw new DomainException('Link expirado ou encerrado. Solicite um novo link ao provedor.',403);
 $document=contratos_document_digits($access['cpf_cnpj']);$rows=contratos_installations($conecta,$document);$row=contratos_select_installation($rows,null,$access['uuid'],CONTRATOS_DIR);
 contratos_public_set_document($document);if(!session_regenerate_id(true))throw new RuntimeException('Session renewal failed');
 unset($_SESSION['contratos_public_grants'],$_SESSION['contratos_public_selected'],$_SESSION['contratos_selfie_proofs'],$_SESSION['contratos_contact_challenge']);
 $_SESSION['contratos_public_csrf']=bin2hex(random_bytes(32));
 $_SESSION['contratos_contact_proof']=array('document'=>$document,'expires'=>time()+min(3600,max(0,(int)$access['remaining'])),'exception'=>(int)$access['id'],'uuid'=>$row['uuid_cliente']);
 session_write_close();header('Location: escolher_instalacao.php',true,303);exit;
}catch(Throwable$error){contratos_public_error($error);}
