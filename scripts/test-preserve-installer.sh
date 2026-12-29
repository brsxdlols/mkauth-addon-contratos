#!/bin/sh
set -eu
repo=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
[ "$(id -u)" -eq 0 ] || { echo "Run as root in a test environment"; exit 1; }
fixture=$(mktemp -d /tmp/contratos-installer-test.XXXXXX)
trap 'rm -rf "$fixture"' EXIT
export MKAUTH_ROOT="$fixture/mk"
export CONTRATOS_BACKUP_ROOT="$fixture/backups"
export CONTRATOS_SIGNATURE_BACKUP_DIR="$fixture/signature-backups"
mkdir -p "$MKAUTH_ROOT/admin/addons" "$MKAUTH_ROOT/admin/arquivos/client" "$MKAUTH_ROOT/mkfiles" "$fixture/bin"
# Fail if installation or rollback tries to use SQL commands.
for tool in mysql mysqldump; do
 printf '#!/bin/sh\necho SQL_CALLED >> "%s/sql-called"\nexit 99\n' "$fixture" > "$fixture/bin/$tool"
 chmod +x "$fixture/bin/$tool"
done
real_php=$(command -v php)
printf '#!/bin/sh\ncase "$1" in */seed-contracts.php) exit 0;; esac\nexec "%s" "$@"\n' "$real_php" > "$fixture/bin/php"
chmod +x "$fixture/bin/php"
export PATH="$fixture/bin:$PATH"
! grep -E 'mysqldump|mysql[[:space:]]+-' "$repo/installers/install.sh" "$repo/installers/rollback.sh"
stat -c '%u %g %a' "$MKAUTH_ROOT/admin/arquivos" "$MKAUTH_ROOT/mkfiles" > "$fixture/native-dir-modes"
printf 'original signed document' > "$MKAUTH_ROOT/admin/arquivos/client/contrato_original.pdf"
printf 'signature image' > "$MKAUTH_ROOT/mkfiles/assinatura_provedor"
sha256sum "$MKAUTH_ROOT/admin/arquivos/client/contrato_original.pdf" "$MKAUTH_ROOT/mkfiles/assinatura_provedor" > "$fixture/doc-check"
sh "$repo/installers/install.sh" > "$fixture/new-install.log"
addon="$MKAUTH_ROOT/admin/addons/contratos"
[ "$(stat -c '%a' "$addon/logs")" = 775 ]
[ "$(stat -c '%a' "$addon/index.php")" = 644 ]
printf '<?php /* custom database connection */\n' > "$addon/database/conexao.php"
printf '<?php /* custom storage config */\n' > "$addon/config.php"
printf 'CUSTOM CONTRACT TEMPLATE' > "$addon/modelo_contrato_padrao.html"
printf 'diagnostic history' > "$addon/logs/fixture.log"
sha256sum "$addon/database/conexao.php" "$addon/config.php" "$addon/modelo_contrato_padrao.html" "$addon/logs/fixture.log" > "$fixture/config-check"
# Quality and Uplink: managed code is replaced but its owner and mode survive.
echo 'old code' > "$addon/index.php"
chown 0:0 "$addon/index.php"
chmod 0755 "$addon/index.php" "$addon/logs"
chown 0:33 "$addon/logs/fixture.log"
chmod 0640 "$addon/logs/fixture.log" "$addon/config.php"
chmod 2750 "$addon/functions"
mkdir "$addon/logs/archive"
chmod 0700 "$addon/logs/archive"
metadata() {
 (cd "$addon"; find . -printf '%P|%U|%G|%m\n' | LC_ALL=C sort)
}
metadata > "$fixture/before"
check_modes() {
 metadata > "$fixture/after"
 diff -u "$fixture/before" "$fixture/after"
}
sh "$repo/installers/install.sh" > "$fixture/upgrade.log"
cmp "$repo/addons/contratos/index.php" "$addon/index.php"
check_modes
sha256sum -c "$fixture/config-check"
sha256sum -c "$fixture/doc-check"
check_modes
# Even old backups containing SQL must never restore database content.
latest=$(readlink -f "$CONTRATOS_BACKUP_ROOT/mkauth-addon-contratos-latest")
printf 'DELETE FROM sis_contrato;' > "$latest/contracts-before.sql"
sh "$repo/installers/rollback.sh" > "$fixture/rollback.log"
sha256sum -c "$fixture/config-check"
sha256sum -c "$fixture/doc-check"
check_modes
# Force an installation failure after file replacement; verify automatic rollback.
cp -a "$repo" "$fixture/broken"
printf '<?php exit(17);\n' > "$fixture/broken/installers/update-addon-js.php"
if sh "$fixture/broken/installers/install.sh" > "$fixture/failure.log" 2>&1; then
 echo "Expected installer failure"; exit 1
fi
sha256sum -c "$fixture/config-check"
sha256sum -c "$fixture/doc-check"
check_modes
[ ! -e "$fixture/sql-called" ]
stat -c '%u %g %a' "$MKAUTH_ROOT/admin/arquivos" "$MKAUTH_ROOT/mkfiles" > "$fixture/native-dir-modes-after"
cmp "$fixture/native-dir-modes" "$fixture/native-dir-modes-after"
mkdir -p "$MKAUTH_ROOT/include"
native="$MKAUTH_ROOT/include/addons.inc.hhvm"
echo native > "$native"
chmod 0640 "$native"
stat -c '%u %g %a %i' "$native" > "$fixture/native"
ln -sfn "$native" "$addon/addons.class.php"
metadata > "$fixture/before"
sh "$repo/installers/install.sh" > "$fixture/native.log"
check_modes
[ "$(readlink "$addon/addons.class.php")" = "$native" ]
stat -c '%u %g %a %i' "$native" | cmp - "$fixture/native"
grep -qx native "$native"
ln -s "$native" "$addon/other-link"
if sh "$repo/installers/install.sh" > "$fixture/refusal.log" 2>&1; then exit 1; fi
grep -q 'link ou arquivo especial' "$fixture/refusal.log"
echo 'PASS: new install, update, rollback and failure recovery preserve configuration and documents without SQL.'
