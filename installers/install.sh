#!/bin/sh
set -eu

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
REPOSITORY_DIR=$(CDPATH= cd -- "$SCRIPT_DIR/.." && pwd)
MKAUTH_ROOT=${MKAUTH_ROOT:-/opt/mk-auth}
ADDONS_DIR="$MKAUTH_ROOT/admin/addons"
SOURCE_DIR="$REPOSITORY_DIR/addons/contratos"
TARGET_DIR="$ADDONS_DIR/contratos"
STORAGE_DIR="$MKAUTH_ROOT/admin/arquivos"
SIGNATURE_DIR="$MKAUTH_ROOT/mkfiles"
SIGNATURE_BACKUP_DIR=${CONTRATOS_SIGNATURE_BACKUP_DIR:-/var/backups/mkauth-addon-contratos-assinaturas}
BACKUP_ROOT=${CONTRATOS_BACKUP_ROOT:-/root/backups}
VERSION=$(tr -d '\r\n' < "$REPOSITORY_DIR/VERSION")
TIMESTAMP=$(date +%Y%m%d-%H%M%S)
BACKUP_DIR="$BACKUP_ROOT/mkauth-addon-contratos-$TIMESTAMP-v$VERSION-$$"
STAGE_DIR="$ADDONS_DIR/.contratos.install.$$"
SUCCESS=0
MUTATED=0

log() {
    printf '%s\n' "[contratos] $*"
}

fail() {
    printf '%s\n' "[contratos] ERRO: $*" >&2
    exit 1
}

restore_on_error() {
    exit_code=$?
    trap - EXIT HUP INT TERM
    if [ "$SUCCESS" -eq 1 ]; then
        return
    fi

    if [ -f "$BACKUP_DIR/apparmor/pending" ]; then
        python3 -I -B "$SCRIPT_DIR/apparmor.py" restore "$BACKUP_DIR/apparmor" || log "ERRO: confira o backup do AppArmor em $BACKUP_DIR"
    fi
    if [ "$MUTATED" -eq 1 ] && [ -d "$BACKUP_DIR" ]; then
        printf '%s\n' "[contratos] A instalacao falhou; restaurando o backup..." >&2

        if [ -e "$TARGET_DIR" ]; then
            failed_dir="$ADDONS_DIR/.contratos.failed.$$"
            mv "$TARGET_DIR" "$failed_dir" 2>/dev/null || true
        fi

        if [ -e "$BACKUP_DIR/previous-live-addon" ]; then
            mv "$BACKUP_DIR/previous-live-addon" "$TARGET_DIR" 2>/dev/null || true
        elif [ -d "$BACKUP_DIR/addon" ]; then
            mv "$BACKUP_DIR/addon" "$TARGET_DIR" 2>/dev/null || true
        fi

        if [ -f "$BACKUP_DIR/addon.js" ] && [ -f "$BACKUP_DIR/addon-js-path" ]; then
            addon_js_restore=$(cat "$BACKUP_DIR/addon-js-path")
            cp -a "$BACKUP_DIR/addon.js" "$addon_js_restore" 2>/dev/null || true
        elif [ -f "$BACKUP_DIR/menu-created" ] && [ -f "$ADDON_JS" ]; then
            mv "$ADDON_JS" "$BACKUP_DIR/menu-failed.js" || log "ERRO: conferir menu"
        fi


    fi

    if [ -d "$STAGE_DIR" ]; then
        rm -rf "$STAGE_DIR"
    fi

    exit "$exit_code"
}
trap restore_on_error EXIT
trap 'exit 1' HUP INT TERM

[ "$(id -u)" -eq 0 ] || fail "execute como root"
[ -d "$ADDONS_DIR" ] || fail "MK Auth nao encontrado em $MKAUTH_ROOT"
[ -d "$SOURCE_DIR" ] || fail "payload do addon nao encontrado em $SOURCE_DIR"
[ -s "$SOURCE_DIR/modelo_contrato_padrao.html" ] || fail "modelo de contrato padrao ausente"
[ -s "$SOURCE_DIR/modelo_contrato_fidelidade.html" ] || fail "modelo com fidelidade ausente"

for command_name in php find cp mv mkdir chmod chown date; do
    command -v "$command_name" >/dev/null 2>&1 || fail "comando obrigatorio ausente: $command_name"
done

php -r 'exit(extension_loaded("gd") ? 0 : 1);' \
    || fail "a extensao GD do PHP e obrigatoria para tratar a assinatura"

if [ -f "$ADDONS_DIR/addon.js" ]; then
    ADDON_JS="$ADDONS_DIR/addon.js"
elif [ -f "$MKAUTH_ROOT/admin/addon.js" ]; then
    ADDON_JS="$MKAUTH_ROOT/admin/addon.js"
else
    ADDON_JS="$ADDONS_DIR/addon.js"
fi

# Do not follow local links when merging files or applying metadata as root.
[ ! -L "$TARGET_DIR" ] || fail "diretorio do addon e um link simbolico"
if [ -d "$TARGET_DIR" ]; then
    native="$TARGET_DIR/addons.class.php"
    if [ -L "$native" ]; then
        [ "$(readlink "$native")" = "$MKAUTH_ROOT/include/addons.inc.hhvm" ] && [ -f "$native" ] \
            || fail "link nativo de addons.class.php invalido"
    fi
    special=$(find "$TARGET_DIR" ! -type d ! -type f ! \( -type l -path "$native" \) -print -quit)
    [ -z "$special" ] || fail "link ou arquivo especial no addon; revise antes de atualizar"
fi

log "validando PHP do pacote"
find "$SOURCE_DIR" -type f -name '*.php' -exec php -l {} \; >/dev/null
php -l "$SCRIPT_DIR/update-addon-js.php" >/dev/null

log "criando backup em $BACKUP_DIR"
mkdir -p "$BACKUP_DIR"
chmod 0700 "$BACKUP_DIR"
printf '%s\n' "$ADDON_JS" > "$BACKUP_DIR/addon-js-path"
printf '%s\n' "$VERSION" > "$BACKUP_DIR/version"

if [ -d "$TARGET_DIR" ]; then
    cp -a "$TARGET_DIR" "$BACKUP_DIR/addon"
    printf '%s\n' "yes" > "$BACKUP_DIR/addon-existed"
else
    printf '%s\n' "no" > "$BACKUP_DIR/addon-existed"
fi

if [ -f "$ADDON_JS" ]; then
    cp -a "$ADDON_JS" "$BACKUP_DIR/addon.js"
else
    : > "$BACKUP_DIR/menu-created"
fi

log "preparando arquivos do addon"
[ "$STAGE_DIR" != "$ADDONS_DIR" ] || fail "diretorio temporario invalido"
rm -rf "$STAGE_DIR"
mkdir -p "$STAGE_DIR"
cp -a "$SOURCE_DIR/." "$STAGE_DIR/"
find "$STAGE_DIR" -type f -iname 'desktop.ini' -delete
find "$STAGE_DIR" -type d -exec chmod 0755 {} \;
find "$STAGE_DIR" -type f -exec chmod 0644 {} \;
find "$STAGE_DIR" -type f -name '*.sh' -exec chmod 0755 {} \;
chown -R www-data:www-data "$STAGE_DIR"

# Defaults apply only to new paths. Existing logs are copied below.
mkdir -p "$STAGE_DIR/logs"
chmod 0775 "$STAGE_DIR/logs"

# Keep local uploads and other unmanaged assets inside the addon as well.
if [ -d "$TARGET_DIR" ]; then cp -an "$TARGET_DIR/." "$STAGE_DIR/"; fi
# Preserve local paths, database configuration and diagnostic history on upgrades.
for local_file in config.php database/conexao.php addons.class.php modelo_contrato_padrao.html modelo_contrato_fidelidade.html; do
    if [ -f "$TARGET_DIR/$local_file" ]; then
        cp -a "$TARGET_DIR/$local_file" "$STAGE_DIR/$local_file"
    fi
done
if [ -d "$TARGET_DIR/logs" ]; then
    cp -a "$TARGET_DIR/logs" "$STAGE_DIR/"
fi

if [ -d "$TARGET_DIR" ]; then
    mv "$TARGET_DIR" "$BACKUP_DIR/previous-live-addon"
    MUTATED=1
    previous="$BACKUP_DIR/previous-live-addon"
    cp -an "$previous/." "$STAGE_DIR/"
    # GNU cp copies permissions (including ACLs) and ownership, never old code.
    # Do this before publishing the staged tree so failure restores the live copy.
    log "preservando proprietarios, grupos e permissoes do addon"
    if [ -L "$previous/addons.class.php" ]; then
        # cp -a has preserved the native link. Never apply attributes through it.
        [ -L "$STAGE_DIR/addons.class.php" ] && [ "$(readlink "$STAGE_DIR/addons.class.php")" = "$MKAUTH_ROOT/include/addons.inc.hhvm" ] || fail "link nativo nao preservado"
        find "$previous" -mindepth 1 -maxdepth 1 ! -name addons.class.php -exec cp -R --attributes-only --preserve=mode,ownership -t "$STAGE_DIR" -- {} +
        chown --reference="$previous" "$STAGE_DIR"
        chmod --reference="$previous" "$STAGE_DIR"
    else
        cp -R --attributes-only --preserve=mode,ownership "$previous/." "$STAGE_DIR/"
    fi
fi
MUTATED=1
mv "$STAGE_DIR" "$TARGET_DIR"

log "registrando menu no addon.js"
php "$SCRIPT_DIR/update-addon-js.php" "$ADDON_JS"
chown www-data:www-data "$ADDON_JS"
chmod 0644 "$ADDON_JS"

log "modelos e documentos existentes preservados; provisionamento inicial somente quando seguro"

log "ajustando diretorios de PDFs e da assinatura"
# Existing native storage/branding directories retain their owner and mode.
if [ ! -d "$STORAGE_DIR" ]; then
    mkdir -p "$STORAGE_DIR"
    chown www-data:www-data "$STORAGE_DIR"
    chmod 0770 "$STORAGE_DIR"
fi
if [ ! -d "$SIGNATURE_DIR" ]; then
    mkdir -p "$SIGNATURE_DIR"
    chown www-data:www-data "$SIGNATURE_DIR"
    chmod 0770 "$SIGNATURE_DIR"
fi
mkdir -p "$SIGNATURE_BACKUP_DIR"
chown www-data:www-data "$SIGNATURE_BACKUP_DIR"
chmod 0700 "$SIGNATURE_BACKUP_DIR"
[ -d "$TARGET_DIR/logs" ] || fail "diretorio de logs ausente"

grep -q 'MKAUTH-CONTRATOS-MENU-BEGIN' "$ADDON_JS" || fail "atalho do menu nao foi gravado"
[ -f "$TARGET_DIR/index.php" ] || fail "arquivo principal do addon nao foi instalado"
[ -f "$TARGET_DIR/upload_assinatura_provedor.php" ] || fail "upload da assinatura nao foi instalado"
[ -f "$TARGET_DIR/functions/normalizar_assinatura.php" ] || fail "tratamento da assinatura nao foi instalado"
[ -f "$TARGET_DIR/functions/contract_history.php" ] || fail "historico de vigencias nao foi instalado"
[ -f "$TARGET_DIR/renovacao.php" ] || fail "tela de renovacao nao foi instalada"
[ -s "$TARGET_DIR/vendor/html2pdf.bundle.min.js" ] || fail "gerador local de PDF nao foi instalado"
[ -s "$TARGET_DIR/vendor/pdfjs/legacy/build/pdf.min.js" ] || fail "visualizador local de PDF nao foi instalado"
[ -s "$TARGET_DIR/vendor/pdfjs/legacy/build/pdf.worker.min.js" ] || fail "worker local de PDF nao foi instalado"
[ -s "$TARGET_DIR/js/document-viewer.js" ] || fail "controle de visualizacao de contratos ausente"
[ -w "$TARGET_DIR/logs" ] || fail "diretorio de diagnostico do envio sem permissao de escrita"
[ -w "$SIGNATURE_BACKUP_DIR" ] || fail "diretorio de backup da assinatura sem permissao de escrita"

# Never touch the host's policy when staging a different MK-AUTH root.
if [ "$MKAUTH_ROOT" = /opt/mk-auth ]; then
    log "verificando AppArmor para o PHP Central"
    if command -v python3 >/dev/null 2>&1; then
        python3 -I -B "$SCRIPT_DIR/apparmor.py" install "$BACKUP_DIR/apparmor"
    elif [ -e /sys/kernel/security/apparmor/profiles ] || grep -qs '^[Yy1]' /sys/module/apparmor/parameters/enabled; then
        fail "AppArmor ativo exige Python 3 para validar a configuraÃ§Ã£o"
    else
        log "AppArmor nÃ£o detectado e Python 3 ausente. Sem alteraÃ§Ãµes de polÃ­tica."
    fi
else
    log "Raiz alternativa: polÃ­tica AppArmor do sistema nÃ£o alterada."
fi
if [ "$(cat "$BACKUP_DIR/addon-existed")" = "no" ]; then
    php "$SCRIPT_DIR/seed-contracts.php" "$TARGET_DIR" --first-install
else
    php "$SCRIPT_DIR/seed-contracts.php" "$TARGET_DIR"
fi
ln -sfn "$BACKUP_DIR" "$BACKUP_ROOT/mkauth-addon-contratos-latest"
SUCCESS=1
if [ -f "$BACKUP_DIR/apparmor/pending" ]; then
    mv "$BACKUP_DIR/apparmor/pending" "$BACKUP_DIR/apparmor/applied" || log "AVISO: confira o marcador do backup AppArmor."
fi

log "instalacao concluida com sucesso"
log "addon: $TARGET_DIR"
log "menu: $ADDON_JS"
log "backup: $BACKUP_DIR"
log "acesso: /admin/addons/contratos/"

