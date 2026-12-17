<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require __DIR__.'/database/conexao.php';
require_once __DIR__.'/functions/contract_document.php';
$uuid=(string)($_GET['uuid']??'');$client=contratos_admin_assert_client($conecta,$uuid);
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$file=contratos_document_file($conecta,$uuid,CONTRATOS_DIR);
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: SAMEORIGIN');
$mode=(string)($_GET['mode']??'view');
if(in_array($mode,array('document','download'),true)){
    header('Content-Type: '.$file['mime']);header('Content-Disposition: '.($mode==='download'?'attachment':'inline').'; filename="'.$file['filename'].'"');header('Content-Length: '.filesize($file['path']));readfile($file['path']);exit;
}
function documentEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
$url='visualizar.php?uuid='.rawurlencode($uuid);
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contrato cadastrado</title>
<style>*{box-sizing:border-box}html,body{margin:0;height:100%;font:14px Arial,sans-serif;background:#edf2f7;color:#243449}body{display:flex;flex-direction:column}header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 18px;background:white;border-bottom:1px solid #dbe3ed;flex-wrap:wrap}h1{font-size:17px;margin:0}p{margin:4px 0 0;color:#64748b;font-size:12px}nav{display:flex;gap:8px;flex-wrap:wrap}nav a,nav button{border:1px solid #cbd9e8;background:#fff;color:#245681;border-radius:7px;padding:9px 13px;text-decoration:none;font:600 13px Arial;cursor:pointer}nav a:first-child{background:#1764dc;border-color:#1764dc;color:#fff}.document-area{flex:1;min-height:0;overflow:auto;text-align:center}.document-area iframe{width:100%;height:100%;border:0}.document-area img{display:block;max-width:100%;height:auto;margin:20px auto;background:white}#printHelp{padding:8px 18px;background:#fff8df;color:#6d570c;margin:0}#printHelp[hidden]{display:none}@media print{header,#printHelp{display:none!important}html,body,.document-area{height:auto;overflow:visible;background:white}.document-area img{max-width:100%;margin:0}}@media(max-width:600px){header{padding:12px}nav{width:100%}nav>*{flex:1;text-align:center}}</style></head>
<body><header><div><h1>Contrato cadastrado</h1><p><?= documentEscape($client['nome']) ?></p></div><nav><a href="<?= documentEscape($url.'&mode=download') ?>">Baixar</a><button id="printDocument" type="button">Imprimir</button><a href="index.php?client=<?= documentEscape(rawurlencode($uuid)) ?>" target="_top">Detalhes</a></nav></header>
<p id="printHelp" hidden>Use o ícone de impressão do visualizador. Se necessário, <a href="<?= documentEscape($url.'&mode=document') ?>" target="_blank" rel="noopener">abra o documento em uma nova aba</a>.</p>
<main class="document-area"><?php if($file['mime']==='application/pdf'):?><iframe id="contractPdf" title="Documento do contrato" src="<?= documentEscape($url.'&mode=document') ?>#toolbar=1"></iframe><?php else:?><img alt="Documento do contrato cadastrado" src="<?= documentEscape($url.'&mode=document') ?>"><?php endif;?></main>
<script>document.getElementById('printDocument').addEventListener('click',function(){const frame=document.getElementById('contractPdf');if(!frame){window.print();return;}try{frame.contentWindow.focus();frame.contentWindow.print();}catch(error){}document.getElementById('printHelp').hidden=false;});</script></body></html>
