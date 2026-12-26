<?php
require_once __DIR__.'/functions/admin_access.php';
contratos_admin_bootstrap();
if(!isset($Manifest)||!is_object($Manifest))$Manifest=json_decode(file_get_contents(__DIR__.'/manifest.json'));

// Processar o upload pela mesma entrada autenticada que renderiza o addon.
// Isso preserva o bootstrap e a sessão do MK Auth em todas as instalações.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['contratos_action'] ?? '') === 'upload_assinatura_provedor'
) {
    require __DIR__ . '/upload_assinatura_provedor.php';
}

// O MK Auth mantém CSS e JavaScript em cache por longos períodos.
// Versionar as URLs impede que HTML novo seja combinado com assets antigos.
$assetVersion = (
    isset($Manifest)
    && is_object($Manifest)
    && isset($Manifest->{'version'})
) ? (string) $Manifest->{'version'} : (string) filemtime(__FILE__);

// Token e status do upload da assinatura do provedor
if (empty($_SESSION['contratos_assinatura_csrf'])) {
    $_SESSION['contratos_assinatura_csrf'] = bin2hex(random_bytes(32));
}

$assinaturaProvedorPath = '/opt/mk-auth/mkfiles/assinatura_provedor';
$assinaturaProvedorExiste = is_file($assinaturaProvedorPath);
$assinaturaProvedorVersao = $assinaturaProvedorExiste ? (string) filemtime($assinaturaProvedorPath) : '';
$assinaturaFlash = $_SESSION['contratos_assinatura_flash'] ?? null;
unset($_SESSION['contratos_assinatura_flash']);
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
// Verificar permissões antes de carregar a página
require_once 'functions/verificar_apparmor.php';
$diagnostico = verificarAppArmor();

// Se houver problema de permissões, redirecionar para diagnóstico
if (!$diagnostico['ok']) {
    header('Location: diagnostico.php');
    exit;
}


include __DIR__.'/functions/dados_index.php';
?>
<!DOCTYPE html>
<html lang="pt-BR" class="has-navbar-fixed-top">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta charset="UTF-8">
    <title>MK-AUTH :: <?php echo htmlspecialchars($Manifest->{'name'}, ENT_QUOTES, 'UTF-8'); ?></title>

    <link href="../../estilos/mk-auth.css" rel="stylesheet" type="text/css" />
    <link href="../../estilos/font-awesome.css" rel="stylesheet" type="text/css" />
    <link href="../../estilos/bi-icons.css" rel="stylesheet" type="text/css" />
    <link href="css/index.css?v=<?= rawurlencode($assetVersion) ?>" rel="stylesheet" type="text/css" />

    <script src="../../scripts/jquery.js"></script>
    <script src="../../scripts/mk-auth.js"></script>

</head>

<body>
    <?php include('../../topo.php'); ?>
    <?php if($contactPending):?><p role="status" style="max-width:1400px;margin:16px auto;padding:12px;background:#EFF3F9;border-radius:12px"><a href="solicitacoes_contato.php"><?= $contactPending ?> solicitação(ões) de WhatsApp confiável aguardando revisão</a></p><?php endif;?>

    <!-- Cabeçalho do Addon -->
    <div class="addon-header">
        <div class="addon-header-content">
            <div class="addon-info">
                <h1 class="addon-title">
                    <i class="bi-file-earmark-text"></i>
                    <?php echo htmlspecialchars($Manifest->{'name'}, ENT_QUOTES, 'UTF-8'); ?>
                </h1>

            </div>
        </div>
        
        <!-- Seletor de Tema -->
        <div class="theme-selector-container">
            <button class="theme-toggle-btn" onclick="toggleThemeMenu()">
                <i class="bi-palette"></i>
            </button>
            <div class="theme-menu" id="themeMenu">
                <div class="theme-option" data-theme="default" onclick="changeTheme('default')">
                    <div class="theme-preview">
                        <span style="background: #209cee"></span>
                        <span style="background: #23d160"></span>
                        <span style="background: #ff3860"></span>
                    </div>
                    <span>Padrão</span>
                </div>
                <div class="theme-option" data-theme="dark" onclick="changeTheme('dark')">
                    <div class="theme-preview">
                        <span style="background: #363636"></span>
                        <span style="background: #48c78e"></span>
                        <span style="background: #f14668"></span>
                    </div>
                    <span>Escuro</span>
                </div>
                <div class="theme-option" data-theme="ocean" onclick="changeTheme('ocean')">
                    <div class="theme-preview">
                        <span style="background: #006994"></span>
                        <span style="background: #00d1b2"></span>
                        <span style="background: #ffdd57"></span>
                    </div>
                    <span>Oceano</span>
                </div>
                <div class="theme-option" data-theme="sunset" onclick="changeTheme('sunset')">
                    <div class="theme-preview">
                        <span style="background: #ff6b6b"></span>
                        <span style="background: #ffa502"></span>
                        <span style="background: #ff6348"></span>
                    </div>
                    <span>Pôr do Sol</span>
                </div>
                <div class="theme-option" data-theme="nature" onclick="changeTheme('nature')">
                    <div class="theme-preview">
                        <span style="background: #27ae60"></span>
                        <span style="background: #2ecc71"></span>
                        <span style="background: #95a5a6"></span>
                    </div>
                    <span>Natureza</span>
                </div>
            </div>
        </div>
    </div>

    <div class="conteiner">
        <?php if (is_array($assinaturaFlash) && !empty($assinaturaFlash['message'])): ?>
            <div class="signature-flash signature-flash-<?= ($assinaturaFlash['type'] ?? '') === 'success' ? 'success' : 'error' ?>">
                <i class="<?= ($assinaturaFlash['type'] ?? '') === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
                <span><?= htmlspecialchars($assinaturaFlash['message'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($resumoContratos['pending'])): ?>
        <div role="alert" style="padding:16px;background:#fff3cd;color:#854d0e;margin-bottom:16px;border-radius:12px">
            <?= (int) $resumoContratos['pending'] ?> documento(s) pendente(s) de revisão. Os documentos existentes foram preservados.
        </div>
        <?php endif; ?>
        <div class="contract-alerts" aria-label="Resumo dos contratos">
            <button type="button" class="contract-card card-all active" data-status="todos" onclick="filtrarPorCard('todos', this)">
                <span class="contract-card-label">Todos</span><strong><?= (int) $resumoContratos['all'] ?></strong><small>clientes ativos cadastrados</small>
            </button>
            <button type="button" class="contract-card card-active" data-status="active" onclick="filtrarPorCard('active', this)">
                <span class="contract-card-label">Ativos</span><strong><?= (int) $resumoContratos['active'] ?></strong><small>vigência em dia</small>
            </button>
            <button type="button" class="contract-card card-warning" data-status="warning" onclick="filtrarPorCard('warning', this)">
                <span class="contract-card-label">A vencer</span><strong><?= (int) $resumoContratos['warning'] ?></strong><small>nos próximos 60 dias</small>
            </button>
            <button type="button" class="contract-card card-expired" data-status="expired" onclick="filtrarPorCard('expired', this)">
                <span class="contract-card-label">Vencidos</span><strong><?= (int) $resumoContratos['expired'] ?></strong><small>pedindo renovação</small>
            </button>
            <button type="button" class="contract-card card-pending" data-status="pending" onclick="filtrarPorCard('pending', this)">
                <span class="contract-card-label">Pendências</span><strong><?= (int) $resumoContratos['pending'] ?></strong><small>modelo ausente ou sem texto</small>
            </button>
            <button type="button" class="contract-card card-missing" data-status="missing" onclick="filtrarPorCard('missing', this)">
                <span class="contract-card-label">Sem contrato</span><strong><?= (int) $resumoContratos['missing'] ?></strong><small>nenhum documento anexado</small>
            </button>
            <button type="button" class="contract-card card-attached" data-status="attached" onclick="filtrarPorCard('attached', this)">
                <span class="contract-card-label">Sem vencimento</span><strong><?= (int) $resumoContratos['attached'] ?></strong><small>anexos sem prazo informado</small>
            </button>
        </div>

        <section class="contract-filter-panel" aria-label="Filtros dos contratos">
            <div class="contract-filter-grid">
                <div class="contract-filter-field field-search"><label for="searchInput">Buscar cliente</label><input type="text" id="searchInput" placeholder="Nome, login, CPF/CNPJ ou código" value="<?= contratos_escape($termoBusca) ?>" oninput="agendarBuscaContratos()"></div>
                <div class="contract-filter-field field-status"><label for="filterSelect">Situação</label><select id="filterSelect" onchange="filterTable()" aria-label="Situação do contrato"><option value="todos">Todos os contratos</option><option value="active">Contratos ativos</option><option value="warning">A vencer em 60 dias</option><option value="expired">Contratos vencidos</option><option value="pending">Pendências: modelo ausente</option><option value="missing">Clientes sem contrato</option><option value="attached">Sem vencimento</option></select></div>
                <div class="contract-filter-field"><label for="expiryFrom">Vencimento de</label><input type="date" id="expiryFrom" value="<?= contratos_escape($catalogPage['date_from']) ?>" onchange="filterTable()"></div>
                <div class="contract-filter-field"><label for="expiryUntil">Vencimento até</label><input type="date" id="expiryUntil" value="<?= contratos_escape($catalogPage['date_to']) ?>" onchange="filterTable()"></div>
                <div class="contract-filter-field"><label for="pageSize">Por página</label><select id="pageSize" onchange="filterTable()"><option>25</option><option>50</option><option>100</option></select></div>
                <button type="button" class="contract-clear-period" onclick="limparPeriodoContratos()">Limpar período</button>
            </div>
            <div class="contract-actions">
            <form
                id="signatureUploadForm"
                class="signature-upload-container"
                action="index.php"
                method="post"
                enctype="multipart/form-data"
            >
                <input
                    type="hidden"
                    name="contratos_action"
                    value="upload_assinatura_provedor"
                >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['contratos_assinatura_csrf'], ENT_QUOTES, 'UTF-8') ?>"
                >
                <input
                    type="file"
                    id="signatureFileInput"
                    name="assinatura_provedor"
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    hidden
                    onchange="enviarAssinaturaProvedor(this)"
                >
                <button
                    type="button"
                    id="signatureUploadButton"
                    class="signature-upload-btn"
                    onclick="selecionarAssinaturaProvedor()"
                    title="Enviar a imagem usada como assinatura do provedor nos contratos"
                >
                    <?php if ($assinaturaProvedorExiste): ?>
                        <span class="signature-preview">
                            <img
                                src="/mkfiles/assinatura_provedor?v=<?= urlencode($assinaturaProvedorVersao) ?>"
                                alt="Assinatura atual"
                            >
                        </span>
                    <?php else: ?>
                        <i class="bi-image"></i>
                    <?php endif; ?>
                    <span><?= $assinaturaProvedorExiste ? 'Atualizar Assinatura' : 'Enviar Assinatura' ?></span>
                </button>
            </form>

            <div class="backup-container">
                <button class="backup-btn" onclick="fazerBackupContratos()" title="Abrir página para baixar todos os contratos">
                    <i class="bi-download"></i>
                    <span>Baixar Todos os Contratos</span>
                </button>
            </div>
            </div>
        </section>

        <div class="table-container">
            <table id="clientTable">
                <thead>
                    <tr>
                        <th class="desktop-title">NOME DO CLIENTE</th>
                        <th class="desktop-title">STATUS</th>
                        <th class="desktop-title">DATA CONTRATO</th>
                        <th class="desktop-title">DATA EXPIRAÇÃO</th>
                        <th class="desktop-title">TEMPO RESTANTE</th>
                        <th class="desktop-title">CONTRATO</th>
                        <th class="desktop-title">RENOVAR</th>
                        <th class="desktop-title">EXCLUIR</th>
                        <th class="mobile-title">CLIENTE</th>
                        <th class="mobile-title">ST</th>
                        <th class="mobile-title">CRIADO</th>
                        <th class="mobile-title">EXPIRA</th>
                        <th class="mobile-title">RESTA</th>
                        <th class="mobile-title">PDF</th>
                        <th class="mobile-title">REN</th>
                        <th class="mobile-title">EXC</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($resultados as $resultado): 
                        $tempoRestante = $resultado['tempo_restante'];
                    ?>
                        <tr data-status="<?= htmlspecialchars($resultado['status_key'], ENT_QUOTES, 'UTF-8') ?>">
                            <td data-label="Cliente" style="text-align: left;"><?= htmlspecialchars($resultado['nome_cliente'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Situação">
                                <span class="status-dot" style="background-color: <?= $resultado['status_color'] ?>;" title="<?= $resultado['status_label'] ?>"></span>
                                <span class="status-text"><?= $resultado['status_label'] ?></span>
                            </td>
                            <td data-label="Início"><?= $resultado['data_criacao_formatada'] ?></td>
                            <td data-label="Vencimento"><?= $resultado['data_expiracao_formatada'] ?></td>
                            <td data-label="Tempo restante"><?= $tempoRestante ?></td>
                            <?php
                            $caminhoArquivo=$resultado['caminho_arquivo'];
                            ?>

                            <td data-label="Contrato e liberações">
                                <?php if (!$resultado['caminho_arquivo']): ?>
                                <a class="attach-btn" href="anexar_contrato.php?uuid=<?= rawurlencode($resultado['uuid_cliente']) ?>">Anexar contrato</a>
                                <br><a class="attach-btn" href="liberar_selfie.php?uuid=<?= rawurlencode($resultado['uuid_cliente']) ?>">Liberação da selfie</a>
                                <br><a class="attach-btn" href="liberar_contato.php?uuid=<?= rawurlencode($resultado['uuid_cliente']) ?>">Liberar sem validar contato</a>
                                <?php else: ?>
                                <a href="<?= htmlspecialchars($caminhoArquivo,ENT_QUOTES,'UTF-8') ?>" target="_blank" title="Abrir documento do contrato">
                                    <img src="images/pdf.png" alt="Contrato" width="23" height="23">
                                </a>
                                <?php if ($resultado['anexado']): ?><small class="attachment-label">Anexado</small><?php endif; ?>
                                <?php endif; ?>
                                <?php if(!empty($resultado['history_url'])): ?><br><a href="<?= contratos_escape($resultado['history_url']) ?>">Histórico anterior</a><?php endif; ?>
                            </td>

                            <td data-label="Renovar">
                                <?php if ($resultado['caminho_arquivo'] && !$resultado['anexado'] && $resultado['status_key'] !== 'pending'): ?>
                                <button type="button" class="renew-btn" data-uuid="<?= htmlspecialchars($resultado['uuid_cliente'], ENT_QUOTES, 'UTF-8') ?>" data-login="<?= htmlspecialchars($resultado['login'], ENT_QUOTES, 'UTF-8') ?>" data-nome="<?= htmlspecialchars($resultado['nome_cliente'], ENT_QUOTES, 'UTF-8') ?>" title="Renovar a vigência deste contrato">
                                    <i class="bi-pencil-square"></i><span>Renovar</span>
                                </button>
                                <?php else: ?>--<?php endif; ?>
                            </td>

                            <td data-label="Excluir">
                                <?php if ($resultado['caminho_arquivo'] && !$resultado['anexado']): ?>
                                <i class="bi-trash3-fill" style="font-size: 18px; color: #ff3860 !important; cursor: pointer;"
                                    data-delete-path="<?= htmlspecialchars('/opt/mk-auth' . strtok($resultado['caminho_arquivo'],'?'), ENT_QUOTES, 'UTF-8') ?>"
                                    title="Excluir o contrato atual"></i>
                                <?php else: ?>--<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination-container">
            <?php 
            // Calcular os números de início e fim dos registros mostrados
            $registroInicio = $totalRegistros > 0 ? $offset + 1 : 0;
            $registroFim = min($offset + $registrosPorPagina, $totalRegistros);
            ?>
            <div class="pagination-info">
                Mostrando <?= $registroInicio ?> até <?= $registroFim ?> de <?= $totalRegistros ?> registros
            </div>
            <div class="pagination-controls">
                <?php if ($paginaAtual > 1): ?>
                    <a href="<?= contratos_page_url(1) ?>" class="pagination-btn" title="Primeira página">1</a>
                <?php endif; ?>
                
                <?php if ($paginaAtual > 2): ?>
                    <a href="<?= contratos_page_url($paginaAtual - 1) ?>" class="pagination-btn"><?= $paginaAtual - 1 ?></a>
                <?php endif; ?>

                <span class="pagination-btn active"><?= $paginaAtual ?></span>

                <?php if ($paginaAtual < $totalPaginas - 1): ?>
                    <a href="<?= contratos_page_url($paginaAtual + 1) ?>" class="pagination-btn"><?= $paginaAtual + 1 ?></a>
                <?php endif; ?>

                <?php if ($paginaAtual < $totalPaginas): ?>
                    <?php if ($paginaAtual < $totalPaginas - 1): ?>
                        <span class="pagination-dots">...</span>
                    <?php endif; ?>
                    <a href="<?= contratos_page_url($totalPaginas) ?>" class="pagination-btn" title="Última página"><?= $totalPaginas ?></a>
                <?php endif; ?>

                <a href="<?= contratos_page_url(min($paginaAtual + 1, $totalPaginas)) ?>" class="pagination-btn next-btn" title="Próxima">Próxima »</a>
                <a href="<?= contratos_page_url($totalPaginas) ?>" class="pagination-btn last-btn" title="Última">Última »</a>
            </div>
        </div>
    </div>

    <div id="renewalModal" class="renewal-modal" aria-hidden="true">
        <button type="button" class="renewal-modal-backdrop" aria-label="Fechar renovação" data-renewal-close></button>
        <section class="renewal-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="renewalModalTitle">
            <header class="renewal-modal-header">
                <h2 id="renewalModalTitle">Renovar contrato</h2>
                <button type="button" class="renewal-modal-close" aria-label="Fechar renovação" data-renewal-close>&times;</button>
            </header>
            <iframe id="renewalModalFrame" title="Renovação de contrato" src="about:blank"></iframe>
        </section>
    </div>

    <?php include('../../baixo.php'); ?>

    <script src="../../menu.js.hhvm"></script>
    <script src="js/themes.js"></script>
    
    <dialog id="providerSignatureModal" aria-labelledby="providerSignatureTitle">
        <div class="provider-signature-heading"><h2 id="providerSignatureTitle">Assinatura do provedor</h2><button type="button" onclick="document.getElementById('providerSignatureModal').close()" aria-label="Fechar visualização da assinatura">Fechar ×</button></div>
        <p class="provider-signature-description">Confira a assinatura utilizada nos contratos do provedor.</p>
        <div class="provider-signature-preview"><?php if($assinaturaProvedorExiste):?><img src="/mkfiles/assinatura_provedor?v=<?= urlencode($assinaturaProvedorVersao) ?>" alt="Assinatura atual do provedor"><?php else:?><p>Nenhuma assinatura cadastrada.</p><?php endif;?></div>
        <div class="provider-signature-actions"><button type="button" onclick="alterarAssinaturaProvedor()"><?= $assinaturaProvedorExiste?'Alterar assinatura':'Selecionar assinatura' ?></button></div>
    </dialog>

    <script>
    window.contractPage = <?= json_encode(array_diff_key($catalogPage,array('rows'=>true)),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    </script>
    <script src="js/index.js?v=<?= rawurlencode($assetVersion) ?>"></script>
</body>

</html>
