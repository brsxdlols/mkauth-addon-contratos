<?php
require_once __DIR__.'/functions/public_access.php';
try {
    contratos_public_start();$document=$_SESSION['contratos_public_document']??'';
    if($document===''){header('Location: login.php',true,303);exit;}
    require __DIR__.'/database/conexao.php';
    require_once __DIR__.'/functions/provider_support.php';$supportLinks=contratos_provider_support($conecta);
    $rows=contratos_installations($conecta,$document);$numbers=contratos_contact_numbers($rows);
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
        contratos_public_csrf_check($_POST['csrf']??'');
        $challenge=$_SESSION['contratos_contact_challenge']??array();
        contratos_contact_attempt($conecta,$document);
        $choice=is_string($_POST['contact']??null)?$_POST['contact']:'';
        $number=$challenge['choices'][$choice]??'';
        $digits=is_string($_POST['digits']??null)?$_POST['digits']:'';
        if(($challenge['expires']??0)<time()||($challenge['document']??'')!==$document||!isset($numbers[$number])||!preg_match('/^[0-9]{4}$/D',$digits)||!hash_equals(substr((string)$number,-4),$digits)){
            $error='Não foi possível confirmar. Confira os quatro últimos dígitos do contato cadastrado.';
        }else{
            if(!session_regenerate_id(true))throw new RuntimeException('Session renewal failed');
            $_SESSION['contratos_contact_proof']=array('document'=>$document,'contact'=>hash('sha256',(string)$number),'expires'=>time()+3600);
            unset($_SESSION['contratos_contact_challenge']);
            $_SESSION['contratos_public_csrf']=bin2hex(random_bytes(32));
            session_write_close();header('Location: escolher_instalacao.php',true,303);exit;
        }
    }
    $choices=array();foreach($numbers as$number=>$label)$choices[bin2hex(random_bytes(16))]=(string)$number;
    $_SESSION['contratos_contact_challenge']=array('document'=>$document,'expires'=>time()+600,'choices'=>$choices);
    $csrf=$_SESSION['contratos_public_csrf'];session_write_close();
}catch(Throwable $error){contratos_public_error($error);}
function contactEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Confirmar contato</title><link rel="stylesheet" href="css/portal.css?v=<?=rawurlencode(contratos_asset_version())?>"><link rel="stylesheet" href="css/login.css?v=<?=rawurlencode(contratos_asset_version())?>"></head>
<body class="contract-portal"><main class="form-container"><img class="provider-logo" src="/mkfiles/logo.jpg" alt="Provedor"><h1>Confirme seu contato</h1><p>Digite os quatro últimos dígitos do contato cadastrado para consultar seus contratos.</p>
<?php if(isset($error)):?><p role="alert"><?=contactEscape($error)?></p><?php endif;?>
<?php if($choices):?><form method="post"><input type="hidden" name="csrf" value="<?=contactEscape($csrf)?>">
<?php foreach($choices as$token=>$number):?><label><input type="radio" name="contact" value="<?=contactEscape($token)?>" required <?=count($choices)===1?'checked':''?>> <?=contactEscape($numbers[$number].': '.contratos_contact_mask($number))?></label><?php endforeach;?>
<label for="digits">Últimos quatro dígitos</label><input id="digits" name="digits" type="text" inputmode="numeric" autocomplete="off" pattern="[0-9]{4}" minlength="4" maxlength="4" required><button type="submit">Confirmar contato</button></form>
<?php else:?><p>Não foi possível disponibilizar a confirmação. Fale com o provedor para conferir seu cadastro.</p><?php endif;?>
<details class="provider-support" <?=!$choices?'open':''?>><summary>Não lembro</summary><div class="support-channels"><p>Fale com o suporte do provedor para conferir seu contato cadastrado.</p>
<?php foreach($supportLinks as$link):?><a href="<?=contactEscape($link['href'])?>" target="_blank" rel="noopener noreferrer"><?=contactEscape($link['label'])?></a><?php endforeach;?>
<?php if(!$supportLinks):?><p>Os canais de suporte não estão disponíveis nesta página. Procure o atendimento do seu provedor.</p><?php endif;?></div></details>
<a class="portal-back" href="login.php"><span aria-hidden="true">←</span> Voltar</a></main></body></html>
