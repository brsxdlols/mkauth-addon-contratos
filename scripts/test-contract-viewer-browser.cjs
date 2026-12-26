const puppeteer=require(process.env.PUPPETEER_MODULE_PATH || 'puppeteer-core');
const fs=require('fs'),path=require('path'),assert=require('assert/strict');
const [base,root]=process.argv.slice(2);
(async()=>{
 const browser=await puppeteer.launch({executablePath:process.env.CONTRACT_TEST_BROWSER || (process.platform==='win32'?'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe':'/usr/bin/chromium'),headless:true,userDataDir:path.join(root,'cdp-profile'),args:['--disable-gpu','--disable-background-networking','--disable-extensions','--no-first-run','--no-default-browser-check']});
 const results=[];
 try{
  for(const width of [390,1440]){
   const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
   await page.setViewport({width,height:900,deviceScaleFactor:width===390?2:1,isMobile:width===390,hasTouch:width===390});
   await page.evaluateOnNewDocument(()=>{window.printCalls=0;window.print=()=>{window.printCalls++;};});
   await page.goto(base+'outer-'+width+'.html',{waitUntil:'networkidle0',timeout:30000});
   const frame=page.frames().find(f=>f.url().endsWith('/viewer.html'));assert(frame);
   await frame.waitForFunction(()=>document.body.dataset.documentReady||document.body.dataset.documentError,{timeout:30000});
   const metrics=await frame.evaluate(()=>({ready:document.body.dataset.documentReady,error:document.body.dataset.documentError,debug:document.body.dataset.testError,pages:document.querySelectorAll('.pdf-page[data-rendered=true]').length,width:innerWidth,scrollWidth:document.documentElement.scrollWidth,status:document.getElementById('documentStatus').textContent}));
   assert.equal(metrics.ready,'true',JSON.stringify({metrics,errors}));assert.equal(metrics.pages,2);assert(metrics.scrollWidth<=metrics.width);
   await frame.evaluate(()=>document.querySelectorAll('.pdf-page')[1].scrollIntoView());assert(await frame.evaluate(()=>document.getElementById('documentArea').scrollTop>0));
   const popupPromise=new Promise(resolve=>page.once('popup',resolve));await frame.click('#printDocument');const popup=await popupPromise;
   await popup.waitForFunction(()=>document.body.dataset.documentReady||document.body.dataset.documentError,{timeout:30000});
   assert(await popup.evaluate(()=>window.top===window.self&&!document.getElementById('suiteHeading')));
   assert.equal(await page.evaluate(()=>window.printCalls),0,'Print leaked to Suite page');
   await popup.evaluate(()=>{window.printCalls=0;window.print=()=>{window.printCalls++;};});await popup.click('#printOnlyDocument');assert.equal(await popup.evaluate(()=>window.printCalls),1);
   await popup.emulateMediaType('print');assert.equal(await popup.evaluate(()=>getComputedStyle(document.querySelector('header')).display),'none');
   const bytes=await popup.pdf({preferCSSPageSize:true,printBackground:true,displayHeaderFooter:false});fs.writeFileSync(path.join(root,'printed.pdf'),bytes);
   const printedPages=await popup.evaluate(async()=>{const lib=await import('/vendor/pdfjs/legacy/build/pdf.min.js');lib.GlobalWorkerOptions.workerSrc='/vendor/pdfjs/legacy/build/pdf.worker.min.js';const task=lib.getDocument({url:'/printed.pdf?cache='+Date.now()});const d=await task.promise;const n=d.numPages;await task.destroy();return n;});
   assert.equal(printedPages,2,'Print created extra/missing pages');
   fs.writeFileSync(path.join(root,'printed-contract-fixture.pdf'),bytes);results.push({...metrics,printedPages,parentPrintCalls:0});console.log('PASS mobile/desktop viewer and isolated printing',width,JSON.stringify(results.at(-1)));
   await popup.close();await page.close();
  }
  fs.writeFileSync(path.join(root,'document-browser-results.json'),JSON.stringify(results,null,2));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
