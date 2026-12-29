#!/usr/bin/env python3
"""Maintain only the MK-AUTH PHP Central profile. Run from a trusted installer."""
import argparse
import hashlib
import collections
import datetime
import fcntl
import os
from pathlib import Path
import re
import shutil
import stat
import subprocess
import sys
import tempfile

ETC = Path('/etc/apparmor.d')
ENABLED = Path('/sys/module/apparmor/parameters/enabled')
PROFILES = Path('/sys/kernel/security/apparmor/profiles')
MK = Path('/opt/mk-auth')
PARSER = shutil.which('apparmor_parser') or '/sbin/apparmor_parser'
INCLUDE = '#include <local/mkauth-addon-contratos>'
INC = re.compile(r'^\s*#?include\s+(?:if\s+exists\s+)?(?:<local/mkauth-addon-contratos>|"(?:/etc/apparmor.d/)?local/mkauth-addon-contratos")\s*(?:#.*)?$')
HEADER = re.compile(r'^\s*(?:profile\s+)?(?:(?P<name>[a-zA-Z0-9_.-]+)\s+)?"?(?P<path>/opt/mk-auth/(?:[a-zA-Z0-9._*-]+/)*php-central)"?(?:\s+flags\s*=\s*\([^)]*\))?\s*\{\s*(?:#.*)?$')
RULES = (
    '/opt/mk-auth/admin/addons/contratos/logs/.signing.lock rwk,',
    '/opt/mk-auth/admin/addons/contratos/logs/signing.log rwk,',
    '/opt/mk-auth/admin/arquivos/*/.anexo.lock rwk,',
    'link /opt/mk-auth/admin/arquivos/*/contrato_*.pdf -> /opt/mk-auth/admin/arquivos/*/.contrato-upload-*.tmp.verified,',
)
LABELS = ('lock de assinatura', 'log de assinatura', 'lock de anexo', 'publicação do PDF')


def log(message):
    print('[contratos/apparmor] ' + message, flush=True)


def safe(path):
    if path.is_symlink() or path.resolve() != path.absolute():
        raise RuntimeError('Link simbólico recusado: '+str(path))
    if path.exists():
        st = path.stat()
        if st.st_uid != os.geteuid() or st.st_mode & 0o022:
            raise RuntimeError('Proprietário ou modo inseguro: '+str(path))
        if not path.is_dir() and (not path.is_file() or st.st_nlink != 1):
            raise RuntimeError('Arquivo especial ou compartilhado: '+str(path))


def loaded():
    if PROFILES.is_file():
        return PROFILES.read_text().splitlines()
    labels = set()
    for f in Path('/proc').glob('[0-9]*/attr/current'):
        try:
            labels.add(f.read_text().strip())
        except OSError:
            pass
    return list(labels)


def detect():
    if ENABLED.exists() and ENABLED.read_text().strip().lower() not in ('y','1','yes'):
        log('AppArmor inativo. Nenhuma política alterada.')
        return None
    if not ENABLED.exists() and not PROFILES.exists():
        log('AppArmor ausente ou não visível. Nenhuma política alterada.')
        return None
    profiles = loaded()
    found = []
    for p in sorted(ETC.glob('*')):
        if re.search(r'\.backup-\d{8}_\d{6}$',p.name) or not p.is_file() or p.is_symlink() or p.name.endswith(('~','.bak','.orig','.dpkg-old','.dpkg-new','.disabled','.save')):
            continue
        if p.stat().st_size > 4194304:
            continue
        lines = p.read_bytes().decode('utf8','surrogateescape').splitlines(True)
        for start,line in enumerate(lines):
            m = HEADER.match(line)
            if not m:
                continue
            label = m['name'] or m['path']
            if label+' (enforce)' in profiles:
                found.append((p,lines,start,label))
    if len(found) != 1:
        log('AVISO: AppArmor ativo. Perfil PHP Central em enforce ausente ou ambíguo. Correção não aplicada.')
        return None
    p,lines,start,label = found[0]
    log('Perfil ativo em enforce: '+label+' em '+str(p))
    endings = [i for i,line in enumerate(lines) if re.match(r'^\s*}\s*(?:#.*)?$',line)]
    if len(endings)!=1 or endings[0]<=start:
        raise RuntimeError('Perfil composto ou incompleto. Revisão manual necessária.')
    return p,lines,start,endings[0],label


_private = None
_extra = []


def prepare_parser():
    global PARSER, _private, _extra
    if Path(PARSER).is_file():
        return
    # Debian buster, signed main/binary-amd64 index. Never run a cached executable.
    if os.uname().machine == 'x86_64' and re.search(r'beowulf|buster', Path('/etc/os-release').read_text()):
        filename = 'apparmor_2.13.2-10_amd64.deb'
        paths = [Path('/var/cache/apt/archives')/filename]
        paths += sorted((MK/'backups/codex-install').glob('*/apparmor/parser-package/official-buster-archive/'+filename), reverse=True)
        for path in paths:
            if path.is_symlink() or not path.is_file() or path.stat().st_size > 8000000:
                continue
            with path.open('rb') as stream:
                data = stream.read(8000001)
            if hashlib.sha256(data).hexdigest() != 'bb7bb740d9cbfbbed55d67c6a3698634884e63f3a16e6be625c9cced151ab9d8':
                continue
            _private = tempfile.TemporaryDirectory(dir='/root')
            base = Path(_private.name)
            (base/filename).write_bytes(data)
            subprocess.run(['/usr/bin/dpkg-deb','-x',str(base/filename),str(base)],check=True,timeout=30)
            PARSER = str(base/'sbin/apparmor_parser')
            _extra = ['-I',str(ETC),'-I',str(base/'etc/apparmor.d')]
            log('Parser Debian verificado por SHA256, uso privado temporario.')
            return
    raise RuntimeError('AppArmor ativo sem apparmor_parser ou pacote local verificado.')


def parser(profile, *args):
    prepare_parser()
    result = subprocess.run([PARSER,'-K']+_extra+list(args)+[str(profile)],stdout=subprocess.PIPE,
                            stderr=subprocess.PIPE,timeout=60)
    if result.returncode:
        raise RuntimeError('Falha do parser '+str(args)+': '+result.stderr.decode(errors='replace')[:500])
    return result.stdout.decode(errors='replace')


def validate(p,label):
    names = parser(p,'-Q','-N').splitlines()
    if names != [label]:
        raise RuntimeError('O arquivo não corresponde a um único perfil PHP Central.')
    parser(p,'-Q')
    expanded = parser(p,'-Q','-p')
    active = [line.strip().split('#')[0].strip() for line in expanded.splitlines()]
    if any(active.count(rule)!=1 for rule in RULES):
        raise RuntimeError('As quatro regras devem aparecer uma única vez no perfil expandido.')
    log('Sintaxe válida e quatro regras verificadas sem carregar no kernel.')


def write(path,data):
    fd, name = tempfile.mkstemp(dir=str(path.parent),prefix='.contratos-')
    try:
        with os.fdopen(fd,'wb') as f:
            f.write(data)
            if path.exists():
                st = path.stat()
                os.fchown(fd, st.st_uid, st.st_gid)
                os.fchmod(fd,stat.S_IMODE(st.st_mode))
            else:
                os.fchmod(fd,0o644)
            f.flush()
            os.fsync(fd)
        os.replace(name,str(path))
    finally:
        if os.path.exists(name):
            os.unlink(name)


def diagnostics():
    counts = collections.Counter()
    storage = MK/'admin/arquivos'
    if storage.is_dir():
        for folder in storage.iterdir():
            if folder.is_symlink() or not folder.is_dir():
                continue
            for f in folder.iterdir():
                if f.name.startswith('.contrato-upload-'):
                    counts['temporários'] += 1
                elif f.name=='.contrato-history-pending.php':
                    counts['históricos pendentes'] += 1
                elif f.name=='.anexo.lock':
                    counts['locks'] += 1
        log('Armazenamento padrão: %d temporários, %d históricos pendentes, %d locks.' %
            (counts['temporários'],counts['históricos pendentes'],counts['locks']))
    else:
        log('AVISO: armazenamento padrão ausente.')
    for path in (storage,MK/'admin/addons/contratos/logs'):
        if path.is_dir():
            st=path.stat()
            log('%s uid=%d gid=%d modo=%o' % (path,st.st_uid,st.st_gid,stat.S_IMODE(st.st_mode)))
    for source in (Path('/var/log/kern.log'),Path('/var/log/syslog'),Path('/var/log/audit/audit.log')):
        if not source.is_file():
            continue
        with source.open('rb') as stream:
            stream.seek(max(0,source.stat().st_size-4194304))
            text=stream.read().decode(errors='replace')
        recent(text,str(source))
        return
    try:
        out=subprocess.check_output(['dmesg'],stderr=subprocess.DEVNULL,timeout=10)
        recent(out.decode(errors='replace'),'dmesg')
    except (OSError,subprocess.SubprocessError):
        log('AVISO: registros do kernel indisponíveis.')


def recent(text,source):
    cutoff=datetime.datetime.now().timestamp()-86400
    hits=collections.Counter()
    for line in text.splitlines():
        if 'apparmor="DENIED"' not in line or 'php-central' not in line:
            continue
        if not any(x in line for x in ('/admin/arquivos/','/addons/contratos/')):
            continue
        stamp=re.search(r'audit\((\d+)',line)
        if stamp and int(stamp[1])>=cutoff:
            op=re.search(r'operation="([a-z_]+)"',line)
            hits[op[1] if op else 'outros']+=1
    log('Bloqueios de contratos nas últimas 24h no trecho disponível de %s: %s' % (source,dict(hits)))


def maintain(mode,backup=None):
    repair=mode!='diagnose'
    if not repair:
        diagnostics()
    config=MK/'admin/addons/contratos/config.php'
    if config.is_file() and not config.is_symlink():
        raw=config.read_text(errors='replace')
        if not re.search(r'''(?m)^\s*define\(\s*['"]CONTRATOS_DIR['"]\s*,\s*['"]/opt/mk-auth/admin/arquivos/?['"]\s*\)''',raw):
            log('AVISO: CONTRATOS_DIR personalizado ou dinâmico. As regras cobrem apenas o caminho padrão. Revisão manual necessária.')
    found=detect()
    if not found:
        return 0 if mode=='install' else 2
    p,lines,start,end,label=found
    local=ETC/'local'
    rules=local/'mkauth-addon-contratos'
    for item in (ETC,p,local,rules):
        safe(item)
    prepare_parser()
    indices=[i for i,line in enumerate(lines) if INC.match(line)]
    if any(not start<i<end for i in indices):
        raise RuntimeError('Inclusão fora do perfil esperado.')
    existing=rules.read_bytes() if rules.exists() else b''
    entries=[line.split('#')[0].strip() for line in existing.decode('utf8','surrogateescape').splitlines()]
    missing=[rule for rule in RULES if rule not in entries]
    log('Arquivo local %s. Inclusões: %d.' % ('presente' if rules.exists() else 'ausente',len(indices)))
    for name,rule in zip(LABELS,RULES):
        log('%s: %d regra(s) local(is).' % (name,entries.count(rule)))
    if not repair:
        if missing or len(indices)!=1:
            log('AVISO: configuração incompleta. Execute o reparo pelo instalador.')
            return 2
        validate(p,label)
        return 0
    duplicates=any(entries.count(rule)>1 for rule in RULES)
    if not missing and not duplicates and len(indices)==1:
        validate(p,label)
        log('Configuração já presente. Sem regravação ou recarga.')
        return 0
    if backup is None:
        backup=Path(tempfile.mkdtemp(prefix='contratos-apparmor-',dir='/root'))
    else:
        safe(backup.parent)
        backup.mkdir(mode=0o700)
    log('Backup privado em '+str(backup))
    original=p.read_bytes()
    if original!=''.join(lines).encode('utf8','surrogateescape'):
        raise RuntimeError('Perfil alterado por outro processo.')
    shutil.copy2(str(p),str(backup/'profile'))
    (backup/'name').write_text(p.name)
    if rules.exists():
        shutil.copy2(str(rules),str(backup/'local'))
    if not local.exists():
        (backup/'no-directory').touch()
    if missing or duplicates:
        seen=set()
        kept=[]
        for line,key in zip(existing.splitlines(True),entries):
            if key in RULES and key in seen:
                continue
            seen.add(key)
            kept.append(line)
        addition=('\n# MK-AUTH Contratos - revisão 03\n'+'\n'.join(missing)+'\n').encode()
        (backup/'new-local').write_bytes(b''.join(kept)+(addition if missing else b''))
    if not indices:
        lines.insert(end,'  '+INCLUDE+'\n')
    else:
        for i in indices[1:]:
            lines[i]=''
    candidate=''.join(lines).encode('utf8','surrogateescape')
    if candidate!=original:
        (backup/'new-profile').write_bytes(candidate)
    (backup/'pending').touch()
    try:
        local.mkdir(mode=0o755,exist_ok=True)
        if missing or duplicates:
            log('Completando regras locais sem remover regras existentes.')
            write(rules,(backup/'new-local').read_bytes())
        if candidate!=original:
            log('Ajustando inclusão única no PHP Central.')
            write(p,candidate)
        validate(p,label)
        (backup/'reload').touch()
        parser(p,'-r')
        log('Perfil PHP Central recarregado. Demais serviços intactos.')
    except BaseException:
        restore(backup)
        raise
    return 0


def restore(backup):
    if not (backup/'pending').exists():
        return
    name=(backup/'name').read_text()
    if Path(name).name!=name or name in ('.','..'):
        raise RuntimeError('Backup inválido.')
    p=ETC/name
    local=ETC/'local/mkauth-addon-contratos'
    log('Restaurando arquivos do AppArmor.')
    for key,path in [('profile',p),('local',local)]:
        safe(path)
        new=backup/('new-'+key)
        old=backup/key
        if not new.exists():
            continue
        current=path.read_bytes() if path.exists() else None
        prior=old.read_bytes() if old.exists() else None
        if current==prior:
            continue
        if current!=new.read_bytes():
            raise RuntimeError('Alteração concorrente. Conferir backup '+str(backup))
        if old.exists():
            write(path,prior)
        else:
            path.unlink()
    if (backup/'no-directory').exists() and local.parent.is_dir() and not any(local.parent.iterdir()):
        local.parent.rmdir()
    if (backup/'reload').exists():
        parser(p,'-Q')
        parser(p,'-r')
    (backup/'pending').unlink()
    log('Rollback do AppArmor concluído.')


def main():
    args=argparse.ArgumentParser()
    args.add_argument('action',choices=['diagnose','repair','install','restore'])
    args.add_argument('backup',nargs='?',type=Path)
    opt=args.parse_args()
    if os.geteuid()!=0:
        raise RuntimeError('Execute pelo terminal administrativo como root.')
    if opt.action in ('install','restore') and opt.backup is None:
        args.error('Informe o diretório privado para backup.')
    if opt.action=='diagnose':
        return maintain(opt.action)
    with open('/run/mkauth-addon-contratos-apparmor.lock','a') as lock:
        fcntl.flock(lock,fcntl.LOCK_EX)
        if opt.action=='restore':
            restore(opt.backup)
            return 0
        return maintain(opt.action,opt.backup)


if __name__=='__main__':
    try:
        sys.exit(main())
    except Exception as exc:
        log('ERRO: '+str(exc))
        sys.exit(1)
