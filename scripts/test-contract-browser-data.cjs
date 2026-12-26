const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');
const root = path.join(__dirname, '../addons/contratos');
const signing = fs.readFileSync(path.join(root, 'js/contrato.js'), 'utf8');
const attrs = {'data-uuid':'installation-4','data-bf-selecao':'selection-capability','data-csrf':'public-csrf'};
let beacon;
let sent;
class FixtureFormData { constructor(){this.values=new Map();} append(key,value){this.values.set(key,value);} }
const context = vm.createContext({URLSearchParams, FormData:FixtureFormData, setTimeout:()=>1, clearTimeout:()=>{},
 selfieProof:'fixture-selfie-proof',selfieData:'data:image/png;base64,fixture',
 document:{getElementById:()=>({getAttribute:name=>attrs[name]||'',dataset:{bfSelecao:'selection-capability'}})},
 navigator:{sendBeacon:(url,body)=>{beacon={url,body};return true;}},
 fetch:async(url,options)=>{sent={url,options};return {ok:true,text:async()=>'{"status":"success"}'};}
});
vm.runInContext(signing.slice(signing.indexOf('function userData('), signing.indexOf('function getCoordinates(')), context);
vm.runInContext(signing.slice(signing.indexOf('async function enviarPDF('), signing.indexOf('// Render one A4 page')), context);
async function run(){
 vm.runInContext("registrarEvento('page_ready','fixture')",context);
 assert.equal(beacon.body.get('bf_selecao'),'selection-capability');
 assert.equal(beacon.body.get('csrf'),'public-csrf');
 await vm.runInContext("enviarPDF('fixture-pdf','installation-4','Fixture')",context);
 assert.equal(sent.url,'upload.php');
 assert.equal(sent.options.body.values.get('bf_selecao'),'selection-capability');
 assert.equal(sent.options.body.values.get('csrf'),'public-csrf');
 assert.equal(sent.options.body.values.get('uuid'),'installation-4');
 assert.equal(sent.options.body.values.get('selfie_proof'),'fixture-selfie-proof');
 assert.equal(sent.options.body.values.get('selfie_data'),'data:image/png;base64,fixture');
 const script=fs.readFileSync(path.join(root,'js/index.js'),'utf8');
 const queue=[];const urls=[];const table={setAttribute(){},removeAttribute(){}};
 const elements={searchInput:{value:'12345678901'},filterSelect:{value:'todos'},pageSize:{value:'25'},expiryFrom:{value:'2026-12-01'},expiryUntil:{value:'2026-12-31',setCustomValidity(){},reportValidity(){return true;}},clientTable:table};
 const ctx=vm.createContext({URLSearchParams,console,
  window:{location:{search:'?client=old-installation'},history:{replaceState(){}},addEventListener(){},setTimeout,clearTimeout},
  document:{addEventListener(){},getElementById:id=>elements[id],querySelectorAll:()=>[],querySelector:()=>null},
  fetch:(url)=>{urls.push(url);return new Promise(resolve=>queue.push(resolve));}
 });
 vm.runInContext(script,ctx);
 let pickerOpened=0,previewOpened=0;elements.signatureFileInput={click(){pickerOpened++;}};elements.providerSignatureModal={showModal(){previewOpened++;}};vm.runInContext('selecionarAssinaturaProvedor()',ctx);assert.equal(previewOpened,1);assert.equal(pickerOpened,0,'Preview must not open file picker');vm.runInContext('alterarAssinaturaProvedor()',ctx);assert.equal(pickerOpened,1);
 vm.runInContext('filterTable(false,1);filterTable(false,2);filterTable(false,3)',ctx);
 assert.equal(urls.length,1,'Overlapping requests started');
 assert(urls[0].includes('vencimento_de=2026-12-01')&&urls[0].includes('vencimento_ate=2026-12-31'),'Expiry range absent from request');
 assert(!urls[0].includes('client='),'Searching from a focused contract must search globally');
 queue.shift()({ok:true,json:async()=>({rows:[],total:0,page:1,pages:1,per_page:25,status:'todos'})});
 await new Promise(resolve=>setImmediate(resolve));
 assert.equal(urls.length,2);assert(urls[1].includes('pagina=3'),'Latest requested page was lost');assert(urls[1].includes('vencimento_ate=2026-12-31'),'Pagination lost expiry range');
 queue.shift()({ok:true,json:async()=>({rows:[],total:0,page:3,pages:3,per_page:25,status:'todos'})});
 await new Promise(resolve=>setImmediate(resolve));
 console.log('PASS browser event/upload capability and CSRF bindings, UUID body, global CPF search and one in-flight request with latest-page coalescing');
}
run().catch(error=>{console.error(error);process.exitCode=1;});
