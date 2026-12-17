#!/usr/bin/env python3
"""Two independent PHP processes compete for one synthetic installation."""
from pathlib import Path
import os,tempfile,subprocess,json
ROOT=Path(__file__).resolve().parents[1];PHP=os.environ.get('PHP_BIN','php')
def literal(value):return "'"+str(value).replace('\\','\\\\').replace("'","\\'")+"'"
for attempt in range(8):
    with tempfile.TemporaryDirectory(prefix='contract-concurrency-')as name:
        root=Path(name);storage=root/'storage';storage.mkdir();pdf=root/'input.pdf'
        # Structural fixture, not a cryptographically signed document.
        pdf.write_bytes(b'%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n2 0 obj << /Type /Page >> endobj\n%'+b' fixture'*200+b'\nstartxref\n0\n%%EOF\n')
        script="<?php require "+literal(ROOT/'addons/contratos/functions/document_upload.php')+";$root="+literal(root)+";$history=function()use($root){usleep(150000);return file_put_contents($root.'/history',\"one committed history\\n\",FILE_APPEND|LOCK_EX)!==false;};try{$r=contratos_store_signed_pdf($argv[1],filesize($argv[1]),'same-installation',$root.'/storage',$history,function($a,$b){return copy($a,$b);});echo '201';}catch(DomainException $e){echo $e->getCode();}"
        (root/'race.php').write_text(script,encoding='utf-8')
        first=subprocess.Popen([PHP,str(root/'race.php'),str(pdf)],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
        second=subprocess.Popen([PHP,str(root/'race.php'),str(pdf)],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
        results=[]
        for process in [first,second]:
            out,err=process.communicate(timeout=10);assert process.returncode==0,err.decode();results.append(out.decode())
        assert results.count('201')==1 and all(code in ['201','409','503']for code in results),results
        assert (root/'history').read_text().splitlines()==['one committed history']
        assert (storage/'same-installation/contrato_same-installation.pdf').read_bytes()==pdf.read_bytes()
        assert not (storage/'same-installation/.contrato-history-pending.php').exists()
        print('PASS independent-process upload race: exactly one committed PDF/history, contender refused, no duplicate or overwrite')
