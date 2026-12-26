<?php
require_once __DIR__.'/functions/public_access.php';
try{
    contratos_public_start();
    $sucesso=!empty($_GET['sucesso'])&&!empty($_SESSION['contrato_assinado']);
    if(!$sucesso&&array_key_exists('cpf_cnpj',$_GET)){
        $document=contratos_public_set_document($_GET['cpf_cnpj']);
        $_SESSION['contratos_public_prefill']=$document;
        $_SESSION['contratos_public_auto_consult']=true;
        session_write_close();header('Location: login.php',true,303);exit;
    }
}catch(Throwable$error){contratos_public_error($error);}
if(!$sucesso)require __DIR__.'/functions/dados_contrato.php';
else session_write_close();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $sucesso ? 'Contrato Assinado!' : 'Bem-vindo(a)' ?></title>
    <link rel="stylesheet" href="css/portal.css?v=<?= rawurlencode(contratos_asset_version()) ?>"><link rel="stylesheet" href="css/login.css?v=<?= rawurlencode(contratos_asset_version()) ?>">
    <link href="../../estilos/bi-icons.css" rel="stylesheet" type="text/css" />
</head>

<body class="contract-portal">
<main class="welcome-container"><img class="provider-logo" src="/mkfiles/logo.jpg" alt="Logo do provedor">
    <?php if ($sucesso): ?>
        <!-- Mensagem de Sucesso -->
        <div class="success-icon">
            <i class="bi-check-circle-fill" style="font-size: 80px; color: #28a745;"></i>
        </div>
        <p class="welcome-message" style="color: #28a745;">Contrato Assinado com Sucesso!</p>
        <p class="explanation">
            Seu contrato foi assinado e enviado com sucesso. <br>
            Em breve você receberá uma confirmação no seu email ou WhatsApp.
        </p>
        <p class="explanation">
            <strong>Obrigado por confiar em nossos serviços!</strong>
        </p>
        <button class="confirm-button" onclick="window.location.href='login.php'">
            Voltar ao Início
        </button>
    <?php else: ?>
        <!-- Mensagem de Boas-Vindas -->
        <p class="welcome-message">Olá, <?= htmlspecialchars($nomeresumido,ENT_QUOTES,'UTF-8') ?>! Vamos começar?</p>
        <p class="explanation">
            Estamos prontos para atualizar o seu contrato de serviço conosco. <br>
            Este processo é simples e consiste em duas etapas:
        </p>
        <p class="explanation">
            <strong>1. Leia atentamente o contrato e, ao final, clique no botão “Assinar”.</strong>
        </p>
        
        <p class="explanation">
            <strong>2. Tire uma selfie com o documento de identidade próximo ao rosto, conforme o exemplo:</strong> 
        </p>

     <!-- Imagem de instruções -->
     <img src="images/selfie-instruction.svg?v=<?= rawurlencode(contratos_asset_version()) ?>" alt="Exemplo: pessoa segurando documento próximo ao rosto" class="instruction-image">

        <form method="post" action="contrato.php"><input type="hidden" name="bf_selecao" value="<?= htmlspecialchars($bfMultiToken,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="csrf" value="<?= htmlspecialchars($publicCsrf,ENT_QUOTES,'UTF-8') ?>"><button class="confirm-button">Vamos Iniciar?</button></form>
    <?php endif; ?>
</main>
</body>

</html>


