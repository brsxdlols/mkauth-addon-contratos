#!/usr/bin/env python3
"""Actual HTTP endpoints in a disposable copy; fake DB/renderer/history, no provider data."""
from pathlib import Path
import tempfile, shutil, json, re, subprocess, socket, time, urllib.request, urllib.error, urllib.parse, http.cookiejar, hashlib, os
REPO=Path(__file__).resolve().parents[1];PHP=os.environ.get('PHP_BIN','php')
def literal(value):return "'"+str(value).replace('\\','\\\\').replace("'","\\'")+"'"
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args):return None
with tempfile.TemporaryDirectory(prefix='contracts-http-') as name:
    root=Path(name);addon=root/'admin/addons/contratos';shutil.copytree(REPO/'addons/contratos',addon)
    sessions=root/'sessions';sessions.mkdir();storage=root/'storage';storage.mkdir();state=root/'clients.json';history=root/'history.jsonl'
    (addon/'config.php').write_text('<?php define(\'CONTRATOS_DIR\','+literal(storage)+');')
    (addon/'database/conexao.php').write_text('<?php require_once __DIR__.\'/../config.php\';define(\'CONTRACT_FIXTURE_STATE\','+literal(state)+');define(\'CONTRACT_FIXTURE_HISTORY\','+literal(history)+');require_once '+literal(REPO/'scripts/fixtures/public-contract-db.php')+';')
    (addon/'addons.class.php').write_text("<?php session_name('MKA_FIXTURE_ADMIN');session_start();")
    (addon/'functions/native_contract_renderer.php').write_text("<?php function mka_native_contract_render($db,$login,$text){return $text;}")
    shutil.copyfile(addon/'functions/contract_history.php',addon/'functions/history.original.php')
    (addon/'functions/contract_history.php').write_text("<?php function contratos_ensure_history_schema($db){} function contratos_save_history($db,$uuid,$login,$duration,$user,$start,$notes){return file_put_contents(CONTRACT_FIXTURE_HISTORY,json_encode(array('uuid_cliente'=>$uuid,'login'=>$login,'start_date'=>$start,'end_date'=>date('Y-m-d',strtotime('+12 months',strtotime($start))))).PHP_EOL,FILE_APPEND|LOCK_EX)!==false;}require_once __DIR__.'/history.original.php';")
    # Detector algorithm is exercised separately against a real face and blank photos.
    (addon/'functions/selfie_face.php').write_text('<?php function contratos_selfie_has_face($bytes){return true;}')
    (addon/'send_sms.php').write_text('<?php function send_sms($message){}')
    fields=set(re.findall(r"\$contratoNaoAssinado\['([^']+)'\]",(addon/'functions/dados_contrato.php').read_text(encoding='utf-8')))
    def client(number):
        row=dict.fromkeys(fields,'');row.update(id=number,uuid_cliente='installation-'+str(number),nome='Fixture '+str(number),nome_res='Fixture '+str(number),login='fixture-'+str(number),cpf_cnpj='123.456.789-01',cli_ativado='s',contrato='22',modelo_texto='<p>Complete fixture contract</p>',modelo_ativo='sim',nome_contrato='Fixture',adesao=0,grupo='test',plano='Fixture plan',celular='(11) 99999-4321',fone='(11) 3333-5678')
        return row
    clients=[client(i) for i in range(1,11)];clients[3]['celular']='(21) 98888-1234';clients[7]['cli_ativado']='n';clients[8]['login']='';clients[9]['modelo_texto']=''
    state.write_text(json.dumps(clients),encoding='utf-8');existing=storage/'installation-1';existing.mkdir();(existing/'contrato_original.jpg').write_bytes(b'original signed image')
    legacy_name='a'*48+'.pdf';legacy_directory=root/'contract-uploads';legacy_directory.mkdir();(legacy_directory/legacy_name).write_bytes(b'private legacy original')
    (root/'legacy.json').write_text(json.dumps([dict(id=41,uuid_cliente='installation-3',storage_name=legacy_name,mime='application/pdf',start_date='2020-01-01',end_date=None,uploaded_at='2020-01-01 10:00:00')]),encoding='utf-8')
    seed="session_save_path("+literal(sessions)+");session_name('MKA_FIXTURE_ADMIN');session_id('fixture-administrator');session_start();$_SESSION=array('MKA_Logado'=>1,'MKA_Usuario'=>'fixture','native_permission'=>'untouched');session_write_close();"
    subprocess.run([PHP,'-r',seed],check=True);native=sessions/'sess_fixture-administrator';native_before=native.read_bytes()
    with socket.socket()as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
    log=(root/'server.log').open('wb');server=subprocess.Popen([PHP,'-d','session.save_path='+str(sessions),'-d','session.gc_probability=0','-S','127.0.0.1:'+str(port),'-t',str(root)],stdout=log,stderr=log)
    try:
        end=time.monotonic()+8
        while True:
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1):break
            except OSError:
                if time.monotonic()>end:raise RuntimeError('HTTP fixture unavailable')
                time.sleep(.05)
        jar=http.cookiejar.CookieJar();opener=urllib.request.build_opener(NoRedirect,urllib.request.HTTPCookieProcessor(jar));prefix='http://127.0.0.1:'+str(port)+'/admin/addons/contratos/'
        def request(path,data=None,headers=None):
            req=urllib.request.Request(prefix+path,data=data,headers=headers or {})
            try:r=opener.open(req,timeout=10)
            except urllib.error.HTTPError as error:r=error
            with r:return r.code,r.headers,r.read()
        def form(path,values):return request(path,urllib.parse.urlencode(values).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
        code,h,body=request('login.php');assert code==200
        csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        assert all(c.name=='MKA_CONTRATOS_PUBLIC' for c in jar),'Public flow selected an administrative cookie'
        code,h,body=form('escolher_instalacao.php',{'csrf':csrf,'cpf_cnpj':'12345678901'});assert code==303 and h['Location']=='confirmar_contato.php'
        code,h,body=request('confirmar_contato.php');assert code==200 and b'4321' not in body and b'99999-****' in body
        assert b'<summary>N\xc3\xa3o lembro</summary>'in body and b'class="support-channels"'in body,'Provider support fallback absent'
        csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        choice=re.search(rb'name="contact" value="([a-f0-9]+)"',body)[1].decode()
        code,h,body=form('selecionar_instalacao.php',{'csrf':csrf,'cliente_id':4});assert code==403
        code,h,body=form('confirmar_contato.php',{'csrf':csrf,'contact':choice,'digits':'0000'});assert code==200 and b'Confira' in body
        choice=re.search(rb'name="contact" value="([a-f0-9]+)"',body)[1].decode()
        code,h,body=form('confirmar_contato.php',{'csrf':csrf,'contact':choice,'digits':'4321'});assert code==303
        code,h,body=request('contato_confiavel.php');assert code==200
        csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        code,h,body=form('contato_confiavel.php',{'csrf':csrf,'action':'skip'});assert code==303
        code,h,body=request('escolher_instalacao.php');assert code==200 and body.count(b'<article')==10
        code,h,body=request('contrato.php');assert code==409,'Missing installation selection must not choose the first row'
        for number in [1,3,8,9,10]:
            code,h,body=form('selecionar_instalacao.php',{'csrf':csrf,'cliente_id':number});assert code==409,(number,code)
        def select(number):
            code,h,body=form('selecionar_instalacao.php',{'csrf':csrf,'cliente_id':number});assert code==303
            code,h,body=request('boas_vindas.php');assert code==200
            return re.search(rb'name="bf_selecao" value="([a-f0-9]+)"',body)[1].decode()
        first=select(4);second=select(5)
        code,h,body=form('contrato.php',{'csrf':csrf,'bf_selecao':first});assert code==200 and b'data-uuid="installation-4"'in body and first.encode()in body
        code,h,body=form('contrato.php',{'csrf':'bad','bf_selecao':first});assert code==403
        # A structurally complete fixture PDF. Rendering adapters are tested separately.
        content=b'BT /F1 12 Tf 10 10 Td (Fixture signature and selfie test document) Tj ET\n%'+b' padding'*180
        objects=[b'<< /Type /Catalog /Pages 2 0 R >>',b'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',b'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 150] /Contents 4 0 R >>',b'<< /Length '+str(len(content)).encode()+b' >>\nstream\n'+content+b'\nendstream']
        pdf=b'%PDF-1.4\n';offsets=[]
        for i,item in enumerate(objects):offsets.append(len(pdf));pdf+=str(i+1).encode()+b' 0 obj\n'+item+b'\nendobj\n'
        xref=len(pdf);pdf+=b'xref\n0 5\n0000000000 65535 f \n'+b''.join(('%010d 00000 n \n'%offset).encode()for offset in offsets)+b'trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n'+str(xref).encode()+b'\n%%EOF\n'
        import base64
        selfie=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1EAAAAASUVORK5CYII=')
        selfie_data='data:image/png;base64,'+base64.b64encode(selfie).decode()
        selfie_proofs={}
        def verify_photo(token):
            boundary='FixtureSelfie';parts=[]
            for key,value in {'csrf':csrf,'bf_selecao':token}.items():parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="'+key+'"\r\n\r\n'+value+'\r\n').encode())
            parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="selfie"; filename="selfie.png"\r\nContent-Type: image/png\r\n\r\n').encode()+selfie+b'\r\n');parts.append(('--'+boundary+'--\r\n').encode())
            code,h,body=request('validar_selfie.php',b''.join(parts),{'Content-Type':'multipart/form-data; boundary='+boundary});assert code==200,(code,body[:200]);selfie_proofs[token]=json.loads(body)['proof'];time.sleep(2.1)
        for token in [first,second]:verify_photo(token)
        def upload(uuid,token,document=pdf,csrf_value=None):
            boundary='FixtureContractBoundary';parts=[]
            for key,value in {'csrf':csrf if csrf_value is None else csrf_value,'bf_selecao':token,'selfie_proof':selfie_proofs.get(token,''),'selfie_data':selfie_data}.items():parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="'+key+'"\r\n\r\n'+value+'\r\n').encode())
            parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="arquivo"; filename="fixture.pdf"\r\nContent-Type: application/pdf\r\n\r\n').encode()+document+b'\r\n');parts.append(('--'+boundary+'--\r\n').encode())
            return request('upload.php?uuid='+uuid,b''.join(parts),{'Content-Type':'multipart/form-data; boundary='+boundary})
        code,h,body=upload('installation-5',first);assert code==403
        code,h,body=upload('installation-4',first,csrf_value='bad');assert code==403
        code,h,body=upload('installation-4',first);assert code==201,(code,body[:200])
        saved=storage/'installation-4/contrato_installation-4.pdf';assert saved.read_bytes()==pdf
        code,h,body=upload('installation-4',first);assert code in [403,409] and saved.read_bytes()==pdf
        code,h,body=upload('installation-5',second,b'%PDF-1.4'+b'invalid'*200);assert code==422
        clients[4]['modelo_texto']='Changed after selection';state.write_text(json.dumps(clients),encoding='utf-8')
        code,h,body=upload('installation-5',second);assert code==409
        assert native.read_bytes()==native_before,'Public signing modified administrative session'
        assert (existing/'contrato_original.jpg').read_bytes()==b'original signed image'
        # Expiry is applied only to this fixture's public session.
        public_id=next(c.value for c in jar if c.name=='MKA_CONTRATOS_PUBLIC')
        expire="session_save_path("+literal(sessions)+");session_name('MKA_CONTRATOS_PUBLIC');session_id($argv[1]);session_start();foreach($_SESSION['contratos_public_grants']as&$g)$g['expira']=time()-1;session_write_close();"
        subprocess.run([PHP,'-r',expire,public_id],check=True)
        code,h,body=upload('installation-5',second);assert code==403
        code,h,body=request('ajax_buscar.php');assert code==401 and 'Location'not in h
        code,h,body=request('visualizar.php?uuid=installation-4&mode=document');assert code==302,'Unauthenticated document access must use native login'
        # The administrative catalogue must return one bounded page, never all clients.
        clients.extend(client(i)for i in range(11,511));state.write_text(json.dumps(clients),encoding='utf-8')
        header={'Cookie':'MKA_FIXTURE_ADMIN=fixture-administrator','Accept':'application/json'}
        for number in [1,8,10]:
            code,h,body=request('liberar_selfie.php?uuid=installation-'+str(number),headers=header);assert code==409,(number,code,body[:100])
        code,h,body=request('liberar_selfie.php?uuid=installation-2',headers=header);assert code==200 and b'name="csrf"'in body
        release_csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        code,h,body=request('liberar_selfie.php',urllib.parse.urlencode({'uuid':'installation-2','csrf':'bad','action':'release'}).encode(),dict(header,**{'Content-Type':'application/x-www-form-urlencoded'}));assert code==403
        code,h,body=request('liberar_selfie.php',urllib.parse.urlencode({'uuid':'installation-2','csrf':release_csrf,'action':'release'}).encode(),dict(header,**{'Content-Type':'application/x-www-form-urlencoded'}));assert code==303
        code,h,body=request('ajax_buscar.php?por_pagina=25&pagina=1',headers=header);data=json.loads(body);assert code==200 and len(data['rows'])==25 and data['total']>500,(code,body[:200])
        code,h,body=request('ajax_buscar.php?client=installation-4',headers=header);data=json.loads(body);assert code==200 and len(data['rows'])==1 and data['rows'][0]['uuid_cliente']=='installation-4'
        code,h,body=request('ajax_buscar.php?client=installation-3',headers=header);legacy_row=json.loads(body)['rows'][0];assert legacy_row['status_key']=='attached' and 'documento_legado.php' in legacy_row['caminho_arquivo']
        code,h,body=request('documento_legado.php?uuid=installation-3&id=41',headers=header);assert code==200 and body==b'private legacy original'
        assert (legacy_directory/legacy_name).read_bytes()==b'private legacy original'
        code,h,body=request('visualizar.php?uuid=installation-4',headers=header);assert code==200 and b'Baixar' in body and b'Imprimir' in body and b'Detalhes' in body and b'index.php?client=installation-4' in body
        assert b'<iframe'not in body and b'mode=print'in body and b'Baixar contrato'in body and b'document-viewer.js'in body
        code,h,body=request('visualizar.php?uuid=installation-4&mode=print',headers=header);assert code==200 and b'data-print-mode="1"'in body and b'id="printOnlyDocument"'in body
        code,h,body=request('visualizar.php?uuid=installation-4&mode=document',headers=header);assert code==200 and body==pdf and h['Content-Type']=='application/pdf'
        code,h,body=request('visualizar.php?uuid=installation-4&mode=download',headers=header);assert code==200 and body==pdf and h['Content-Disposition'].startswith('attachment;')
        code,h,body=request('visualizar.php?uuid=installation-1&mode=document',headers=header);assert code==200 and body==b'original signed image' and h['Content-Type']=='image/jpeg'
        code,h,body=request('visualizar.php?uuid=installation-3&mode=document',headers=header);assert code==200 and body==b'private legacy original'
        code,h,body=request('visualizar.php?uuid=installation-2&mode=document',headers=header);assert code==404
        # Genuine HTTP manual attachment with the native admin fixture cookie.
        code,h,body=request('anexar_contrato.php?uuid=installation-6',headers=header);assert code==200
        manual_csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        import base64
        png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1EAAAAASUVORK5CYII=')
        boundary='FixtureManualBoundary';parts=[]
        for key,value in {'csrf':manual_csrf,'start_date':'2020-01-02','end_date':'','origin':'fisico'}.items():parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="'+key+'"\r\n\r\n'+value+'\r\n').encode())
        parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="documento"; filename="signed.png"\r\nContent-Type: image/png\r\n\r\n').encode()+png+b'\r\n');parts.append(('--'+boundary+'--\r\n').encode())
        code,h,body=request('anexar_contrato.php?uuid=installation-6',b''.join(parts),{'Cookie':header['Cookie'],'Content-Type':'multipart/form-data; boundary='+boundary});assert code==302,(code,body[:300])
        manual_files=list((storage/'installation-6').glob('contrato_anexo_*.png'));assert len(manual_files)==1 and manual_files[0].read_bytes()==png
        assert len(history.read_text().splitlines())==1,'Replayed upload wrote duplicate history'
        # A real administrative release issues an opaque, UUID-limited capability.
        code,h,body=request('liberar_contato.php?uuid=installation-4',headers=header);assert code==409
        code,h,body=request('liberar_contato.php?uuid=installation-2',headers=header);assert code==200
        admin_csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        def release(action,csrf_value=admin_csrf):
            return request('liberar_contato.php',urllib.parse.urlencode({'uuid':'installation-2','csrf':csrf_value,'action':action}).encode(),dict(header,**{'Content-Type':'application/x-www-form-urlencoded'}))
        code,h,body=release('release','bad');assert code==403
        code,h,body=release('release');assert code==303
        code,h,body=request('liberar_contato.php?uuid=installation-2',headers=header)
        assisted=re.search(rb'href="(acesso_assistido.php\?t=[a-f0-9]{64})"',body)[1].decode()
        code,h,body=request(assisted);assert code==303 and h['Location']=='escolher_instalacao.php'
        code,h,body=request('escolher_instalacao.php');assert code==200 and body.count(b'<article')==1
        csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        code,h,body=form('selecionar_instalacao.php',{'csrf':csrf,'cliente_id':7});assert code==409,'Assisted link leaked sibling contract'
        assisted_grant=select(2)
        code,h,body=release('revoke');assert code==303
        code,h,body=form('contrato.php',{'csrf':csrf,'bf_selecao':assisted_grant});assert code==403,'Revocation did not revoke existing session'
        code,h,body=request(assisted);assert code==403
        code,h,body=release('release');assert code==303
        code,h,body=request('liberar_contato.php?uuid=installation-2',headers=header)
        assisted=re.search(rb'href="(acesso_assistido.php\?t=[a-f0-9]{64})"',body)[1].decode()
        code,h,body=request(assisted);assert code==303
        code,h,body=request('escolher_instalacao.php');csrf=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
        assisted_grant=select(2);verify_photo(assisted_grant)
        code,h,body=upload('installation-2',assisted_grant);assert code==201,(code,body[:120])
        records=json.loads((root/'contact-exceptions.json').read_text());assert records[-1]['consumed'] and all(x['revoked'] and not x['consumed'] for x in records[:-1]),'Release not consumed after signing'
        code,h,body=request(assisted);assert code==403,'Consumed assisted link reused'
        code,h,body=request('boas_vindas.php?cpf_cnpj=987.654.321-00');assert code==303 and h['Location']=='login.php'
        code,h,body=request('login.php');assert code==200 and b'data-auto-submit="1"'in body and b'98765432100'in body and b'<noscript>'in body
        code,h,body=form('contrato.php',{'csrf':csrf,'bf_selecao':second});assert code==403,'Document switch retained old signing authorization'
        log.flush()
        assert b'Undefined variable' not in (root/'server.log').read_bytes(), 'Undefined variable in signing flow'
        print('PASS HTTP public 10-installation selector, multi-tab exact UUID, CSRF, model change/expiry, real multipart PDF 201, no overwrite/replay, native session isolation, administrative JSON401 and bounded catalogue')
    finally:
        server.terminate();server.wait(timeout=5);log.close()
