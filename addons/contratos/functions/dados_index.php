<?php
require_once __DIR__.'/../database/conexao.php';
require_once __DIR__.'/admin_access.php';
require_once __DIR__.'/contract_catalog.php';
$catalogGroups=contratos_admin_scope($conecta);
$contactWhere='';$contactParams=array();
if($catalogGroups!==null){$contactWhere=' AND c.grupo IN ('.implode(',',array_fill(0,count($catalogGroups),'?')).')';$contactParams=$catalogGroups;}
$contactStmt=$conecta->prepare("SELECT COUNT(*) AS total FROM addon_contratos_contact_requests r WHERE r.status='pending' AND EXISTS(SELECT 1 FROM sis_cliente c WHERE REPLACE(REPLACE(REPLACE(REPLACE(c.cpf_cnpj,'.',''),'-',''),'/',''),' ','')=r.document".$contactWhere.')');
if($contactParams)$contactStmt->bind_param(str_repeat('s',count($contactParams)),...$contactParams);
$contactStmt->execute();$contactPending=(int)$contactStmt->get_result()->fetch_assoc()['total'];$contactStmt->close();
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$catalogPage=contratos_catalog_page(contratos_catalog_load($conecta,CONTRATOS_DIR,$catalogGroups),$_GET);
$resultados=$catalogPage['rows'];$resumoContratos=$catalogPage['summary'];
$totalRegistros=$catalogPage['total'];$totalPaginas=$catalogPage['pages'];$paginaAtual=$catalogPage['page'];$registrosPorPagina=$catalogPage['per_page'];$offset=($paginaAtual-1)*$registrosPorPagina;
$termoBusca=$catalogPage['search'];
function contratos_page_url($page){
 $params=array_intersect_key($_GET,array_flip(array('busca','filtro','client','por_pagina','vencimento_de','vencimento_ate')));$params['pagina']=$page;
 return '?'.htmlspecialchars(http_build_query($params),ENT_QUOTES,'UTF-8');
}
