import { chromium } from 'playwright-core';
const browser = await chromium.launch({executablePath:process.env.BROWSER_BIN || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
const context = await browser.newContext({bypassCSP:true});
const page = await context.newPage();
const findings = [];
try {
  for (const path of ['/', '/shop', '/shop/14-pro-laptop', '/services', '/book-support', '/contact', '/login', '/owner/login']) {
    const response=await page.goto('http://127.0.0.1:8045'+path, {waitUntil:'networkidle'});
    if (!response.ok()) throw new Error(path+' returned '+response.status());
    await page.addScriptTag({path:'node_modules/axe-core/axe.min.js'});
    const result=await page.evaluate(async () => await axe.run({runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}}));
    for (const violation of result.violations) findings.push({path,id:violation.id,nodes:violation.nodes.map(n=>({target:n.target,summary:n.failureSummary}))});
  }
  console.log(JSON.stringify(findings,null,2));
  if (findings.length) process.exitCode=1;
} finally { await browser.close(); }
