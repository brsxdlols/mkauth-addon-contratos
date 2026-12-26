<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require __DIR__.'/database/conexao.php';
require_once __DIR__.'/functions/contract_document.php';require_once __DIR__.'/functions/assets.php';
$uuid=(string)($_GET['uuid']??'');$client=contratos_admin_assert_client($conecta,$uuid);
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$file=contratos_document_file($conecta,$uuid,CONTRATOS_DIR);
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: SAMEORIGIN');header('Referrer-Policy: no-referrer');
$mode=(string)($_GET['mode']??'view');
if(in_array($mode,array('document','download'),true)){
 header('Content-Type: '.$file['mime']);header('Content-Disposition: '.($mode==='download'?'attachment':'inline').'; filename="'.$file['filename'].'"');header('Content-Length: '.filesize($file['path']));readfile($file['path']);exit;
}
$printMode=$mode==='print';
function documentEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
$url='visualizar.php?uuid='.rawurlencode($uuid);$version=rawurlencode(contratos_asset_version());
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contrato cadastrado</title><link rel="stylesheet" href="css/document-viewer.css?v=<?=$version?>"></head>
<body><header class="document-heading"><div><h1><?=$printMode?'Imprimir contrato':'Contrato cadastrado'?></h1><p><?=documentEscape($client['nome'])?></p></div><nav class="document-actions" aria-label="Ações do contrato">
<a class="primary" href="<?=documentEscape($url.'&mode=download')?>" download="<?=documentEscape($file['filename'])?>" target="_blank" rel="noopener noreferrer">Baixar contrato</a>
<?php if($printMode):?><button id="printOnlyDocument" type="button" disabled>Imprimir contrato</button><a href="<?=documentEscape($url)?>">Voltar à visualização</a>
<?php else:?><a id="printDocument" href="<?=documentEscape($url.'&mode=print')?>" target="_blank" rel="noopener noreferrer">Imprimir contrato</a><a href="index.php?client=<?=documentEscape(rawurlencode($uuid))?>" target="_top">Detalhes</a><?php endif;?>
<a href="<?=documentEscape($url.'&mode=document')?>" target="_blank" rel="noopener noreferrer">Abrir original</a></nav></header>
<p id="documentStatus" class="document-status" role="status"><?=$printMode?'Preparando somente o contrato para impressão…':'Carregando o contrato completo…'?></p>
<main class="document-area" id="documentArea" data-source="<?=documentEscape($url.'&mode=document')?>" data-mime="<?=documentEscape($file['mime'])?>" data-print-mode="<?=$printMode?'1':'0'?>"><div class="document-pages" id="documentPages"><?php if($file['mime']!=='application/pdf'):?><img class="document-image" alt="Documento do contrato cadastrado" src="<?=documentEscape($url.'&mode=document')?>"><?php endif;?></div></main>
<noscript><p class="document-fallback">Para visualizar ou imprimir todas as páginas, <a href="<?=documentEscape($url.'&mode=document')?>" target="_blank" rel="noopener noreferrer">abra o arquivo original</a>.</p></noscript>
<script type="module" src="js/document-viewer.js?v=<?=$version?>"></script></body></html>
