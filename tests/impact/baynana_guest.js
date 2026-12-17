const {chromium}=require('playwright-core');
(async()=>{
 const browser=await chromium.launch({headless:true});
 try {
 const page=await browser.newPage({viewport:{width:390,height:844},locale:'ar-DZ',isMobile:true,hasTouch:true});
 page.setDefaultTimeout(12000);
 page.on('pageerror',e=>console.log('page error',e.message.slice(0,140)));
 await page.route('**/*',r=>new URL(r.request().url()).hostname==='127.0.0.1'?r.continue():r.abort());
 const url=process.argv[2];
 if(new URL(url).hostname!=='127.0.0.1')throw Error('local only');
 await page.goto(url);
 await page.fill('#f-pseudo','Test guest');await page.fill('#f-birth','1990-01-01');await page.check('#f-terms');
 await page.click('#f-join');await page.waitForSelector('#active-q');
 const choices=page.locator('#active-q [role="radio"]');
 if(await choices.count()!=4) throw Error('count');
 if((await page.locator('body').innerText()).includes('private-check'))throw Error('premature reveal');
 await choices.nth(1).click();await page.click('#f-confirm');
 await page.waitForFunction(()=>document.body.innerText.includes('private-check'));
 console.log('Mobile guest joined and revealed after both confirmed. Horizontal overflow:',await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth))
 }finally {await browser.close()}
})().catch(e=>{console.log(e.message.slice(0,180));process.exitCode=1})