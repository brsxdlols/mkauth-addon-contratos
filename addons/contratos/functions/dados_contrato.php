<?php



// BF-CONTRATO-CONSISTENCY-v2.5
require_once __DIR__.'/public_access.php';
try {
    contratos_public_start();
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST')contratos_public_csrf_check($_POST['csrf']??'');
    $bfMultiToken=(string)($_POST['bf_selecao']??($_SESSION['contratos_public_selected']??''));
    if($bfMultiToken===''&&!empty($_SESSION['contratos_public_document']))throw new DomainException('Selecione uma instalação antes de abrir o contrato.',409);
    $bfMultiAutorizacao=contratos_public_authorization($bfMultiToken);
    require_once __DIR__.'/../database/conexao.php';
    $contratoNaoAssinado=contratos_public_selected_row($conecta,$bfMultiToken,CONTRATOS_DIR);
    $uuidCliente=(string)$contratoNaoAssinado['uuid_cliente'];
    $cpf_cnpj=contratos_document_digits($contratoNaoAssinado['cpf_cnpj']);
    $publicCsrf=(string)$_SESSION['contratos_public_csrf'];
    session_write_close();
    $birth=trim((string)($contratoNaoAssinado['nascimento']??''));
    $contratoNaoAssinado['nascimento_formatada']=$birth;
    foreach(array('Y-m-d','d/m/Y','d-m-Y','d/m/y') as $format){$parsed=DateTime::createFromFormat('!'.$format,$birth);if($parsed&&$parsed->format($format)===$birth){$contratoNaoAssinado['nascimento_formatada']=$parsed->format('d/m/Y');break;}}
} catch(Throwable $error){contratos_public_error($error);}

    // Se encontrou um contrato não assinado, continua com o processo usando os dados corretos
    $nome = $contratoNaoAssinado['nome'];
    $nomeresumido = $contratoNaoAssinado['nome_res'];
    $login = $contratoNaoAssinado['login'];
    $uuid_cliente = $contratoNaoAssinado['uuid_cliente'];
    $plano = $contratoNaoAssinado['plano'];
    $cep = $contratoNaoAssinado['cep_res'];
    $endereco = $contratoNaoAssinado['endereco_res'];
    $numero = $contratoNaoAssinado['numero_res'];
    $bairro = $contratoNaoAssinado['bairro_res'];
    $cidade = $contratoNaoAssinado['cidade_res'];
    $estado = $contratoNaoAssinado['estado_res'];
    $cadastro = $contratoNaoAssinado['cadastro'];
    $nascimento = $contratoNaoAssinado['nascimento_formatada'];
    $vencimento = $contratoNaoAssinado['venc'];
    $equipamento = $contratoNaoAssinado['equipamento'];
    $adesao = number_format($contratoNaoAssinado['adesao'], 2, ',', '.');
    $cpf_cnpj = $contratoNaoAssinado['cpf_cnpj'];
    $rgcliente = $contratoNaoAssinado['rg'];
    $expedicao_rg = $contratoNaoAssinado['expedicao_rg'];
    $fonecliente = $contratoNaoAssinado['fone'];
    $emailcliente = $contratoNaoAssinado['email'];
    $complrescliente = $contratoNaoAssinado['complemento'];
    $celular2cliente = $contratoNaoAssinado['celular2'];
    $responsavel = $contratoNaoAssinado['responsavel'];
    $termo = $contratoNaoAssinado['termo'];

// Consultar dados do contrato
$stmt_contrato = $conecta->prepare("SELECT texto, nome FROM sis_contrato WHERE codigo = ? AND ativo = 'sim'");
if (!$stmt_contrato) {
    contratos_public_error(new RuntimeException('Model unavailable'));
}
$stmt_contrato->bind_param("s", $contratoNaoAssinado['contrato']);
$stmt_contrato->execute();
$response_contrato = $stmt_contrato->get_result();

if ($response_contrato && $response_contrato->num_rows > 0) {
    $contrato = $response_contrato->fetch_assoc();
    $texto_contrato = $contrato['texto'];
    $nome_contrato = $contrato['nome'];
}
$stmt_contrato->close();
if (trim(html_entity_decode(strip_tags((string) ($texto_contrato ?? '')), ENT_QUOTES, 'UTF-8')) === '') {
    http_response_code(422);
    exit('Contrato indisponível: nenhum modelo com texto está vinculado ao cadastro. Entre em contato com o provedor para corrigir antes de assinar.');
}


// Consultar dados do provedor
$stmt_provedor = $conecta->prepare("SELECT * FROM sis_provedor");
if (!$stmt_provedor) {
    contratos_public_error(new RuntimeException('Provider unavailable'));
}
$stmt_provedor->execute();
$response_provedor = $stmt_provedor->get_result();

if ($response_provedor && $response_provedor->num_rows > 0) {
    $provedor = $response_provedor->fetch_assoc();
    $nome_prov = $provedor['nome'];
    $razao_prov = $provedor['razao'];
    $cnpj_prov = $provedor['cnpj'];
    $endereco_prov = $provedor['endereco'];
    $cep_provedor = $provedor['cep'] ?? '';
    $bairro_prov = $provedor['bairro'];
    $cidade_prov = $provedor['cidade'];
    $estado_prov = $provedor['estado'];
    $fone_prov = $provedor['fone'];
    $celular_prov = $provedor['celular'];
    $email_prov = $provedor['email'];
    $site_prov = $provedor['site'];
}
$stmt_provedor->close();

// Consultar velocidade e valor do plano
$stmt_plano = $conecta->prepare("SELECT veldown, valor FROM sis_plano WHERE nome = ?");
if (!$stmt_plano) {
    contratos_public_error(new RuntimeException('Plan unavailable'));
}
$stmt_plano->bind_param("s", $plano);
$stmt_plano->execute();
$response_plano = $stmt_plano->get_result();

if ($response_plano && $response_plano->num_rows > 0) {
    $plano_info = $response_plano->fetch_assoc();
    $vel_plano = $plano_info['veldown'] / 1000;
    $valor_plano = number_format($plano_info['valor'], 2, ',', '.');
}
$stmt_plano->close();

function getUserIP() {
    // REMOTE_ADDR is established by the web server, not a browser-supplied header.
    return filter_var((string)($_SERVER['REMOTE_ADDR']??''),FILTER_VALIDATE_IP) ?: 'não identificado';
}
