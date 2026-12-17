<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require __DIR__.'/database/conexao.php';require_once __DIR__.'/functions/installation_selection.php';
$groups=contratos_admin_scope($conecta);
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$cpf=contratos_document_digits($_GET['cpf_cnpj']??($_POST['cpf_cnpj']??''));
$clientes=$cpf!==''?contratos_installations($conecta,$cpf):array();
function bf_h($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
header('Referrer-Policy: no-referrer');
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Consulta administrativa multicadastro</title>
<style>
*{box-sizing:border-box}
body{
margin:0;padding:12px;background:#e9eaec;
font-family:Arial,sans-serif;color:#263238
}
main{
max-width:490px;margin:20px auto;
background:white;padding:18px;
border-radius:12px
}
.logo{
display:block;max-width:170px;
max-height:80px;margin:0 auto 15px
}
h2{font-size:17px;margin:14px 0 5px}
p{font-size:13px;line-height:1.4}
article{
border:1px solid #ddd;
border-radius:9px;padding:12px;
margin:8px 0
}
article p{margin:5px 0}
.top{
display:flex;justify-content:space-between;
font-size:14px;margin-bottom:7px
}
.ativo{color:#16803d;font-weight:bold}
.inativo{color:#bd2525;font-weight:bold}
.detalhes{color:#687078}
.status{color:#9a6700;font-size:12px}
.desativado{background:#f5f5f5}
button{
width:100%;border:0;border-radius:6px;
padding:10px;margin-top:6px;
color:white;background:#369b45;
cursor:pointer
}
button:disabled{
background:#e5e7eb;color:#777;
cursor:not-allowed
}
.notice{
background:#fff4d9;padding:8px;
border-radius:6px;font-size:11px
}
footer{
text-align:center;color:#777;
font-size:10px;margin-top:15px
}
button[disabled],button:disabled{background:#e5e7eb!important;color:#777!important;cursor:not-allowed!important}

article.desativado button,
article button[disabled] {
    background: #e5e7eb !important;
    color: #777 !important;
    opacity: 1 !important;
    pointer-events: none !important;
    cursor: not-allowed !important;
}

.bf-sucesso {
    background:#eef8f0;
    border:1px solid #b8dfc1;
    border-radius:8px;
    color:#16803d;
    padding:12px;
    font-size:13px;
    margin:12px 0;
}
.bf-sucesso p {
    margin:5px 0 0;
    font-size:12px;
}
.bf-assinado {
    color:#16803d!important;
    font-weight:bold;
}
.bf-botao-assinado {
    background:#e8f2ea!important;
    color:#16803d!important;
    cursor:not-allowed!important;
}
</style></head><body><main>
<h2>Consulta administrativa multicadastro</h2><p>Confira as instalações vinculadas ao CPF/CNPJ. Esta consulta não altera cadastros, documentos ou vigências.</p>
<form method="get"><label>CPF/CNPJ<input name="cpf_cnpj" value="<?= bf_h($cpf) ?>" required></label><button>Consultar</button></form>
<?php foreach($clientes as$c):if(!contratos_admin_client_allowed($c,$groups))continue;$reason=contratos_installation_reason($c,contratos_existing_documents(CONTRATOS_DIR,(string)$c['uuid_cliente']));$labels=array('inactive'=>'Instalação desativada','invalid_registration'=>'Cadastro sem identificação válida','existing_document'=>'Contrato já existente — indisponível para nova assinatura','invalid_model'=>'Modelo contratual indisponível','eligible'=>'Disponível para assinatura');?>
<article class="<?= $reason==='inactive'?'inativo':'' ?>"><strong>Código: <?= (int)$c['id'] ?></strong><p><?= bf_h($c['nome']) ?></p>
<p><?= bf_h(($c['endereco_res']??'').', '.($c['numero_res']??'').' '.($c['complemento']??'')) ?><br><?= bf_h(($c['bairro_res']??'').' — '.($c['cidade_res']??'').' / '.($c['estado_res']??'')) ?></p>
<p><?= bf_h($c['plano']??'') ?> · <?= ($c['cli_ativado']??'')==='s'?'Ativa':'Desativada' ?> · <?= ($c['bloqueado']??'')==='sim'?'Bloqueada':'Desbloqueada' ?></p><p class="status"><?= bf_h($labels[$reason]) ?></p>
<a href="index.php?client=<?= rawurlencode((string)$c['uuid_cliente']) ?>">Controle desta instalação</a></article>
<?php endforeach;?><footer>Bruno Fontes – Network Consulting | V2.3</footer></main></body></html>
