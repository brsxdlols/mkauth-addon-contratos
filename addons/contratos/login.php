<?php
require_once __DIR__.'/functions/public_access.php';
try{
    contratos_public_start();
    $publicCsrf=$_SESSION['contratos_public_csrf'];
    $prefill=contratos_document_digits($_SESSION['contratos_public_prefill']??'');
    $automatic=!empty($_SESSION['contratos_public_auto_consult'])&&$prefill!=='';
    unset($_SESSION['contratos_public_auto_consult'],$_SESSION['contratos_public_prefill']);
    session_write_close();
    require __DIR__.'/functions/dados_login.php';
}catch(Throwable$error){contratos_public_error($error);}
function loginEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Consultar contratos</title><link rel="stylesheet" href="css/portal.css?v=<?= rawurlencode(contratos_asset_version()) ?>"><link rel="stylesheet" href="css/login.css?v=<?= rawurlencode(contratos_asset_version()) ?>"></head>
<body class="contract-portal"><main class="form-container">
<img class="provider-logo" src="/mkfiles/logo.jpg" width="200" alt="Logo do provedor">
<h1>Seus contratos, em um só lugar</h1><p class="explanation">Informe o CPF ou CNPJ do titular para localizar e selecionar seu contrato.</p>
<form id="contractLookupForm" action="escolher_instalacao.php" method="POST" data-auto-submit="<?= $automatic?'1':'0' ?>">
<input type="hidden" name="csrf" value="<?= loginEscape($publicCsrf) ?>">
<label for="cpf_cnpj">CPF ou CNPJ</label><input type="text" id="cpf_cnpj" name="cpf_cnpj" value="<?= loginEscape($prefill) ?>" inputmode="numeric" autocomplete="off" maxlength="18" required oninput="applyCpfCnpjMask(this)" placeholder="Digite o documento do titular">
<button type="submit">Consultar contratos</button></form>
<?php if($automatic):?><p id="automaticLookupStatus" class="lookup-status" role="status">Preparando a consulta dos seus contratos…</p><noscript><p>Confira o documento preenchido e clique em Consultar contratos.</p></noscript><?php endif;?>
<p class="contact-info">Precisa de ajuda? Entre em contato com seu provedor.<br><?= loginEscape($fone_prov??'') ?> <?= loginEscape($celular_prov??'') ?><br><?= loginEscape($email_prov??'') ?><br><?= loginEscape($site_prov??'') ?></p>
</main><script src="js/login.js?v=<?= rawurlencode(contratos_asset_version()) ?>"></script><script src="js/public-lookup.js?v=<?= rawurlencode(contratos_asset_version()) ?>"></script></body></html>
