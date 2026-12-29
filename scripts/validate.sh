#!/bin/sh
set -eu

REPOSITORY_DIR=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)

for script in "$REPOSITORY_DIR"/installers/*.sh "$REPOSITORY_DIR"/scripts/*.sh; do
    sh -n "$script"
done

if command -v php >/dev/null 2>&1; then
    php "$REPOSITORY_DIR/scripts/test-contract-engine.php" "$REPOSITORY_DIR/addons/contratos/functions/native_contract_engine.php"
    if php -r 'exit(extension_loaded("zip") ? 0 : 1);'; then
        php "$REPOSITORY_DIR/scripts/test-backup-export.php"
        if command -v python3 >/dev/null 2>&1; then python3 "$REPOSITORY_DIR/scripts/test-backup-workers.py"; fi
    fi
    if php -r 'exit(extension_loaded("gd") ? 0 : 1);'; then php "$REPOSITORY_DIR/scripts/test-selfie-face.php" "$REPOSITORY_DIR/scripts/fixtures/astronaut-test.png"; fi
    php "$REPOSITORY_DIR/scripts/test-provider-support.php"
    php "$REPOSITORY_DIR/scripts/test-attachments.php"
    php "$REPOSITORY_DIR/scripts/test-pdf-blank.php"
    php "$REPOSITORY_DIR/scripts/test-installation-selection.php"
    php "$REPOSITORY_DIR/scripts/test-admin-contract-scope.php"
    php "$REPOSITORY_DIR/scripts/test-selection-presentation.php"
    php "$REPOSITORY_DIR/scripts/test-expiry-range.php"
    php "$REPOSITORY_DIR/scripts/test-document-upload.php"
    php "$REPOSITORY_DIR/scripts/test-native-contract.php" "$REPOSITORY_DIR/addons/contratos/functions/native_contract_renderer.php"
    php "$REPOSITORY_DIR/scripts/test-native-contract-modern.php" "$REPOSITORY_DIR/addons/contratos/functions/native_contract_renderer.php"
    find "$REPOSITORY_DIR/addons/contratos" "$REPOSITORY_DIR/installers" \
        -type f -name '*.php' -exec php -l {} \; >/dev/null
fi

if command -v python3 >/dev/null 2>&1; then python3 -B "$REPOSITORY_DIR/scripts/test-apparmor.py"; python3 "$REPOSITORY_DIR/scripts/test-public-contract-http.py"; python3 "$REPOSITORY_DIR/scripts/test-upload-concurrency.py"; fi

if command -v node >/dev/null 2>&1; then node "$REPOSITORY_DIR/scripts/test-contract-browser-data.cjs"; fi

for model in \
    "$REPOSITORY_DIR/addons/contratos/modelo_contrato_padrao.html" \
    "$REPOSITORY_DIR/addons/contratos/modelo_contrato_fidelidade.html"
do
    [ -s "$model" ]
    grep -q '%nomecliente%' "$model"
    grep -q '%cpfcliente%' "$model"
    grep -q '%provedorcidade%' "$model"
    grep -q 'Razão Social: %provedornome%' "$model"
    grep -q 'CNPJ: %provedorcnpj%' "$model"
    grep -q 'Produtos: <strong>%produtos%</strong>' "$model"
    ! grep -q 'Razão Social: %provedorcnpj%' "$model"
done

grep -q 'MKAUTH-CONTRATOS-MENU-BEGIN' "$REPOSITORY_DIR/installers/update-addon-js.php"
grep -q 'CONTRATO DE PRESTAÇÃO DE SERVIÇOS DE INTERNET COM FIDELIDADE DE 1 ANO' \
    "$REPOSITORY_DIR/installers/seed-contracts-lib.php"
grep -q "/opt/mk-auth/mkfiles" \
    "$REPOSITORY_DIR/addons/contratos/upload_assinatura_provedor.php"
grep -q "assinatura_provedor" \
    "$REPOSITORY_DIR/addons/contratos/upload_assinatura_provedor.php"
grep -q 'contratos_assinatura_csrf' \
    "$REPOSITORY_DIR/addons/contratos/index.php"
grep -q 'action="index.php"' \
    "$REPOSITORY_DIR/addons/contratos/index.php"
grep -q 'name="contratos_action"' \
    "$REPOSITORY_DIR/addons/contratos/index.php"
grep -q 'css/index.css?v=' \
    "$REPOSITORY_DIR/addons/contratos/index.php"
grep -q 'js/index.js?v=' \
    "$REPOSITORY_DIR/addons/contratos/index.php"
grep -q "contratos_admin_bootstrap" \
    "$REPOSITORY_DIR/addons/contratos/upload_assinatura_provedor.php"
grep -q "normalizarAssinaturaProvedor" \
    "$REPOSITORY_DIR/addons/contratos/upload_assinatura_provedor.php"
grep -q "imagepng" \
    "$REPOSITORY_DIR/addons/contratos/functions/normalizar_assinatura.php"
grep -q "stable-ref" "$REPOSITORY_DIR/installers/github-install.sh"
grep -q "pdf-keep-together" "$REPOSITORY_DIR/addons/contratos/js/contrato.js"
grep -q "registrar_evento.php" "$REPOSITORY_DIR/addons/contratos/js/contrato.js"
grep -q "sis_contrato_historico" "$REPOSITORY_DIR/addons/contratos/functions/contract_history.php"
grep -q "data-status=\"expired\"" "$REPOSITORY_DIR/addons/contratos/index.php"
grep -q "renewalModalFrame" "$REPOSITORY_DIR/addons/contratos/index.php"
grep -q "contratos-renovacao-refresh" "$REPOSITORY_DIR/addons/contratos/renovacao.php"
! grep -q "window.open" "$REPOSITORY_DIR/addons/contratos/js/index.js"
[ -s "$REPOSITORY_DIR/addons/contratos/vendor/html2pdf.bundle.min.js" ]
[ -s "$REPOSITORY_DIR/addons/contratos/vendor/pico/facefinder" ]
[ -s "$REPOSITORY_DIR/addons/contratos/vendor/pico/LICENSE" ]

echo "Validacao concluida com sucesso."


