<?php
require_once __DIR__.'/functions/admin_access.php';contratos_admin_bootstrap();
require __DIR__.'/database/conexao.php';require_once __DIR__.'/functions/installation_selection.php';
$downloadGroups=contratos_admin_scope($conecta);
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();

// Buscar todos os clientes com contratos
require_once __DIR__.'/functions/backup_export.php';
if (isset($_GET['arquivo'])) {
    $uuid=(string)($_GET['uuid'] ?? '');
    $client=contratos_admin_assert_client($conecta,$uuid);
    if ($client['cli_ativado']!=='s') throw new DomainException('Cadastro inativo.',404);
    foreach (contratos_existing_documents(CONTRATOS_DIR,$uuid) as $path) {
        if (basename($path)!==$_GET['arquivo'] || !is_readable($path)) continue;
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="'.basename($path).'"');
        header('Content-Length: '.filesize($path));
        readfile($path);
        exit;
    }
    throw new DomainException('Documento indisponível.',404);
}
$resultado = contratos_backup_rows($conecta);
if (!$resultado) {
    die('<!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Erro ao Buscar Contratos</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .error-container {
                background: white;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                padding: 40px;
                text-align: center;
                max-width: 600px;
            }
            .error-icon { font-size: 64px; margin-bottom: 20px; }
            h1 { font-size: 24px; color: #333; margin-bottom: 10px; }
            p { color: #666; margin-bottom: 20px; line-height: 1.6; }
            .error-details {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                text-align: left;
                font-family: monospace;
                font-size: 12px;
                color: #e74c3c;
            }
            .btn {
                display: inline-block;
                padding: 12px 30px;
                background: linear-gradient(135deg, #209cee 0%, #23d160 100%);
                color: white;
                text-decoration: none;
                border-radius: 8px;
                font-weight: 600;
                transition: transform 0.3s;
            }
            .btn:hover { transform: translateY(-2px); }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">❌</div>
            <h1>Erro ao Buscar Contratos</h1>
            <p>Ocorreu um erro ao executar a consulta no banco de dados.</p>
            <div class="error-details">' . 'Consulte o log privado do servidor.' . '</div>
            <a href="index.php" class="btn">Voltar</a>
        </div>
    </body>
    </html>
    ');
}

// Criar lista de downloads em HTML
$html = '<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download de Contratos</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #209cee 0%, #23d160 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        .header p {
            opacity: 0.95;
            font-size: 16px;
        }
        .stats {
            display: flex;
            justify-content: space-around;
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
        }
        .stat {
            text-align: center;
        }
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #209cee;
        }
        .stat-label {
            font-size: 14px;
            color: #6c757d;
            margin-top: 5px;
        }
        .actions {
            padding: 20px 30px;
            background: #fff;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #209cee 0%, #23d160 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(32, 156, 238, 0.4);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .list {
            padding: 30px;
            max-height: 600px;
            overflow-y: auto;
        }
        .item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 20px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        .item-info {
            flex: 1;
        }
        .item-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        .item-code {
            font-size: 12px;
            color: #6c757d;
        }
        .item-action {
            display: flex;
            gap: 10px;
        }
        .download-btn {
            padding: 8px 16px;
            background: #209cee;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .download-btn:hover {
            background: #1890d5;
            transform: translateY(-2px);
        }
        .progress-container {
            padding: 20px 30px;
            background: #f8f9fa;
            display: none;
        }
        .progress-bar {
            width: 100%;
            height: 30px;
            background: #e9ecef;
            border-radius: 15px;
            overflow: hidden;
            position: relative;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #209cee 0%, #23d160 100%);
            width: 0%;
            transition: width 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📄 Backup de Contratos</h1>
            <p>Baixe todos os contratos individualmente</p>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-value" id="totalContratos">0</div>
                <div class="stat-label">Total de Contratos</div>
            </div>
            <div class="stat">
                <div class="stat-value" id="baixados">0</div>
                <div class="stat-label">Baixados</div>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" onclick="baixarTodos()">
                <span>⬇️</span> Baixar Todos (Individual)
            </button>
            <button class="btn btn-primary" onclick="window.location.href=\'baixar_zip_contratos.php\'" style="background: linear-gradient(135deg, #ff6b6b 0%, #ffa502 100%);">
                <span>📦</span> Baixar ZIP Compactado
            </button>
            <button class="btn btn-secondary" onclick="window.location.href=\'index.php\'">
                <span>◀️</span> Voltar
            </button>
        </div>

        <div class="progress-container" id="progressContainer">
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill">0%</div>
            </div>
        </div>

        <div class="list" id="contratosList">
';

$contratos = [];
$totalContratos = 0;

foreach (contratos_backup_files($resultado,$downloadGroups,CONTRATOS_DIR) as list($row,$arquivo)) {
    $nomeCliente = htmlspecialchars($row['nome_cliente'], ENT_QUOTES, 'UTF-8');
    $nomeContrato = htmlspecialchars($row['nome_contrato'] ?? 'Anexado', ENT_QUOTES, 'UTF-8');
    $nomeArquivo = basename($arquivo);

    $urlArquivo = 'backup_contratos.php?uuid='.rawurlencode($row['uuid_cliente']).'&amp;arquivo='.rawurlencode($nomeArquivo);

    $html .= '<div class="item">
        <div class="item-info">
            <div class="item-name">' . $nomeCliente . '</div>
            <div class="item-code">Contrato: ' . $nomeContrato . ' | ' . htmlspecialchars($nomeArquivo, ENT_QUOTES, 'UTF-8') . '</div>
        </div>
        <div class="item-action">
            <a href="' . $urlArquivo . '" class="download-btn" download target="_blank" data-index="' . $totalContratos . '">
                📥 Baixar documento
            </a>
        </div>
    </div>';

    $totalContratos++;
}

$resultado->free();
$conecta->close();

$html .= '
        </div>
    </div>

    <script>
        document.getElementById("totalContratos").textContent = ' . $totalContratos . ';

        let baixadosCount = 0;

        function atualizarContador() {
            document.getElementById("baixados").textContent = baixadosCount;
            const percent = Math.round((baixadosCount / ' . $totalContratos . ') * 100);
            document.getElementById("progressFill").style.width = percent + "%";
            document.getElementById("progressFill").textContent = percent + "%";
        }

        function baixarTodos() {
            const links = document.querySelectorAll(".download-btn");
            const progressContainer = document.getElementById("progressContainer");
            progressContainer.style.display = "block";
            baixadosCount = 0;
            atualizarContador();

            let delay = 0;
            links.forEach((link, index) => {
                setTimeout(() => {
                    link.click();
                    baixadosCount++;
                    atualizarContador();
                }, delay);
                delay += 300; // 300ms entre cada download
            });
        }

        // Monitorar cliques individuais
        document.querySelectorAll(".download-btn").forEach(btn => {
            btn.addEventListener("click", function() {
                setTimeout(() => {
                    if (!document.getElementById("progressContainer").style.display ||
                        document.getElementById("progressContainer").style.display === "none") {
                        baixadosCount++;
                        atualizarContador();
                    }
                }, 100);
            });
        });
    </script>
</body>
</html>';

echo $html;
exit;
