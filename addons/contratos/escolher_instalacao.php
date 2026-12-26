<?php
require_once __DIR__.'/functions/public_access.php';
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
try {
    contratos_public_start();
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
        contratos_public_csrf_check($_POST['csrf']??'');
        $cpf=contratos_document_digits($_POST['cpf_cnpj']??'');
        if($cpf==='')throw new DomainException('Informe um CPF ou CNPJ válido.',400);
        contratos_public_query_limit();
        $cpf=contratos_public_set_document($cpf);
    }
    $cpf=(string)($_SESSION['contratos_public_document']??'');
    if($cpf===''){header('Location: login.php');exit;}
    $csrf=$_SESSION['contratos_public_csrf'];session_write_close();
    require __DIR__.'/database/conexao.php';
    $clientes=contratos_contact_rows($conecta,$cpf);
    if(!contratos_contact_valid($clientes,$conecta)){session_write_close();header('Location: confirmar_contato.php',true,303);exit;}
    $requestSaved=!empty($_SESSION['contratos_contact_request_saved']);session_write_close();
    require_once __DIR__.'/functions/selection_presentation.php';
    $situacoes=contratos_selection_statuses($conecta,$clientes,CONTRATOS_DIR);
}catch(Throwable $error){contratos_public_error($error);}
function selectionEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Selecione seu contrato</title><link rel="stylesheet" href="css/portal.css?v=<?= rawurlencode(contratos_asset_version()) ?>"><link rel="stylesheet" href="css/installation-selection.css?v=<?= rawurlencode(contratos_asset_version()) ?>"></head>
<body class="contract-portal"><main class="selection">
<header class="selection-heading"><img src="/mkfiles/logo.jpg" width="170" alt="Provedor"><h1>Selecione seu contrato</h1><p>Confira os dados e a situação do seu contrato antes de continuar.</p><p class="document-consulted"><?= selectionEscape(contratos_public_masked_document($cpf)) ?></p><span class="result-count"><?= count($clientes) ?> <?= count($clientes)===1?'contrato encontrado':'contratos encontrados' ?></span></header>
<div class="installation-grid">
<?php if($requestSaved):?><p role="status">Solicitação de WhatsApp registrada. O provedor poderá revisar o contato.</p><?php endif;?>
<?php if(!$clientes):?><p class="empty-state">Nenhum contrato encontrado para este documento.</p><?php endif;?>
<?php foreach($clientes as$c):$uuid=(string)$c['uuid_cliente'];$docs=contratos_existing_documents(CONTRATOS_DIR,$uuid);$reason=contratos_installation_reason($c,$docs);$status=$situacoes[$uuid];$active=($c['cli_ativado']??'')==='s';?>
<article class="installation-card tone-<?= selectionEscape($status['tone']) ?> <?= !$active?'is-inactive':'' ?>">
<div class="card-heading"><span class="installation-code">Cadastro #<?= (int)$c['id'] ?></span><span class="account-state <?= $active?'account-active':'account-inactive' ?>"><?= $active?'Ativa':'Desativada' ?></span></div>
<div class="holder"><span>Titular do contrato</span><strong><?= selectionEscape(contratos_public_first_name($c['nome']??'')) ?></strong></div><div class="address"><h2><?= selectionEscape(trim(($c['endereco_res']??'').' '.($c['numero_res']??''))) ?></h2><?php if(!empty($c['complemento'])):?><p><?= selectionEscape($c['complemento']) ?></p><?php endif;?><p><?= selectionEscape(($c['bairro_res']??'').' · '.($c['cidade_res']??'').' / '.($c['estado_res']??'')) ?></p></div>
<div class="installation-details"><span>Plano <strong><?= selectionEscape($c['plano']??'—') ?></strong></span><span>Conexão <strong><?= ($c['bloqueado']??'')==='sim'?'Bloqueada':'Desbloqueada' ?></strong></span></div>
<div class="contract-state"><span class="status-label">Contrato</span><strong class="status-badge"><?= selectionEscape($status['label']) ?></strong><p><?= selectionEscape($status['detail']) ?></p></div>
<?php if($reason==='eligible'):?><form method="post" action="selecionar_instalacao.php"><input type="hidden" name="csrf" value="<?= selectionEscape($csrf) ?>"><input type="hidden" name="cliente_id" value="<?= (int)$c['id'] ?>"><button type="submit">Assinar contrato <span aria-hidden="true">→</span></button></form>
<?php else:$notes=array('inactive'=>'Esta instalação está desativada.','invalid_registration'=>'Consulte o provedor para revisar este cadastro.','existing_document'=>'Para renovação ou revisão do documento, fale com o provedor.','invalid_model'=>'O provedor precisa disponibilizar um modelo para esta instalação.');?><p class="availability-note"><?= selectionEscape($notes[$reason]) ?></p><?php endif;?></article>
<?php endforeach;?></div><footer><a href="login.php">← Voltar e informar outro CPF/CNPJ</a></footer>
</main></body></html>
