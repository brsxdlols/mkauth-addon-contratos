<?php
require_once __DIR__.'/functions/public_access.php';
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
try {
    contratos_public_start();
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
        contratos_public_csrf_check($_POST['csrf']??'');
        $cpf=contratos_document_digits($_POST['cpf_cnpj']??'');
        if($cpf==='')throw new DomainException('Informe um CPF ou CNPJ válido.',400);
        $_SESSION['contratos_public_document']=$cpf;
    }
    $cpf=(string)($_SESSION['contratos_public_document']??'');
    if($cpf===''){header('Location: login.php');exit;}
    $csrf=$_SESSION['contratos_public_csrf'];session_write_close();
    require __DIR__.'/database/conexao.php';
    $clientes=contratos_installations($conecta,$cpf);
}catch(Throwable $error){contratos_public_error($error);}
function selectionEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Selecione sua instalação</title><link rel="stylesheet" href="css/login.css">
<style>main{max-width:640px;margin:20px auto;padding:20px;background:white;border-radius:12px}article{padding:16px;margin:14px 0;border:1px solid #d7e0e8;border-radius:10px}article.inactive{background:#eee;color:#68737d}button:disabled{background:#ddd;color:#626b73;cursor:not-allowed}.state{font-weight:bold}p{overflow-wrap:anywhere}</style>
<main><img src="/mkfiles/logo.jpg" width="170" alt="Provedor"><h1>Selecione sua instalação</h1><p>Confira o código e o endereço antes de assinar.</p>
<?php if(!$clientes):?><p>Nenhuma instalação disponível para consulta.</p><?php endif;?>
<?php foreach($clientes as$c):$docs=contratos_existing_documents(CONTRATOS_DIR,(string)$c['uuid_cliente']);$reason=contratos_installation_reason($c,$docs);$labels=array('inactive'=>'Instalação desativada','invalid_registration'=>'Cadastro indisponível','existing_document'=>'Contrato existente — indisponível para nova assinatura','invalid_model'=>'Sem modelo contratual disponível','eligible'=>'Disponível para assinatura');?>
<article class="<?= $reason==='inactive'?'inactive':'' ?>"><strong>Código: <?= (int)$c['id'] ?></strong>
<p><?= selectionEscape(($c['endereco_res']??'').' '.($c['numero_res']??'').' '.($c['complemento']??'')) ?><br><?= selectionEscape(($c['bairro_res']??'').' — '.($c['cidade_res']??'').' / '.($c['estado_res']??'')) ?></p>
<p><?= selectionEscape($c['plano']??'') ?> · <?= ($c['cli_ativado']??'')==='s'?'Ativa':'Desativada' ?> · <?= ($c['bloqueado']??'')==='sim'?'Bloqueada':'Desbloqueada' ?></p><p class="state"><?= selectionEscape($labels[$reason]) ?></p>
<form method="post" action="selecionar_instalacao.php"><input type="hidden" name="csrf" value="<?= selectionEscape($csrf) ?>"><input type="hidden" name="cliente_id" value="<?= (int)$c['id'] ?>"><button type="submit" <?= $reason!=='eligible'?'disabled':'' ?>><?= $reason==='eligible'?'Selecionar contrato':'Indisponível para assinatura' ?></button></form></article>
<?php endforeach;?><a href="login.php">Voltar</a></main></html>
