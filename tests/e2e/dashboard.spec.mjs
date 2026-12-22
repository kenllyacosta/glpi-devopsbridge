// SPDX-License-Identifier: GPL-3.0-or-later
import {test,expect} from '@playwright/test';
const route='/plugins/devopsbridge/front/dashboard.php';
const origin='http://192.168.160.143:8088';
async function login(page,kind='ADMIN'){
  if(process.env.DEVOPSBRIDGE_DISPOSABLE_LAB!=='YES')throw Error('Explicit disposable QA required');
  const user=process.env[`GLPI_QA_${kind}_USER`], password=process.env[`GLPI_QA_${kind}_PASSWORD`];
  if(!user||!password)throw Error('Authorized QA identity required');
  await page.goto('/');await page.locator('#login_name').fill(user);await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
}
test('dashboard denies anonymous, absent rights, foreign entity and invalid filters',async({browser,request})=>{
  expect([302,401,403]).toContain((await request.get(route,{maxRedirects:0})).status());
  for(const kind of ['DENIED','SCOPED']){
    const context=await browser.newContext({baseURL:origin});
    try{const page=await context.newPage();await login(page,kind);
      const response=await page.request.get(route+'?entities_id=0&connections_id=16',{maxRedirects:0});
      expect([400,403]).toContain(response.status());expect(await response.text()).not.toContain('data-dashboard-metric=');
    }finally{await context.close();}
  }
});
test('dashboard renders scoped local metrics and rejects mutation/invalid period',async({page})=>{
  await login(page);
  const target=route+'?entities_id=0&connections_id=16&from=2026-12-19&to=2026-12-21';
  const response=await page.goto(target);expect(response.status()).toBe(200);
  const content=page.locator('[data-devopsbridge-dashboard]');await expect(content).toBeVisible();
  await expect(content.locator('[data-dashboard-metric]')).toHaveCount(10);
  await expect(content.locator('#dashboard-from')).toHaveAttribute('type','date');
  await expect(content.locator('#dashboard-to')).toHaveAttribute('type','date');
  const values=await content.locator('[data-dashboard-metric]').evaluateAll(nodes=>Object.fromEntries(nodes.map(node=>[node.dataset.dashboardMetric,Number(node.textContent)])));
  expect(values.tickets).toBeGreaterThanOrEqual(values.linked);expect(values.linked).toBeGreaterThanOrEqual(2);
  expect(values.pending_escalation).toBeLessThanOrEqual(values.tickets-values.linked);
  expect(values.held_operations).toBeLessThanOrEqual(values.pending_operations);
  for(const label of await content.locator('.form-field > label').all()){
    const id=await label.getAttribute('for');expect(await content.locator('[id]').evaluateAll((nodes,id)=>nodes.some(node=>node.id===id),id)).toBe(true);
  }
  for(const width of [1440,844,390]){
    await page.setViewportSize({width,height:1000});
    await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth-innerWidth)).toBeLessThanOrEqual(1);
    for(const field of await content.locator('.field-container').all()){
      const box=await field.boundingBox();expect(box.x).toBeGreaterThanOrEqual(0);expect(box.x+box.width).toBeLessThanOrEqual(width+1);
    }
  }
  for(const query of ['entities_id[]=0','entities_id=0&connections_id=2147483647','entities_id=0&from=2026-02-30',
    'entities_id=0&from=2026-12-21&to=2026-12-01','entities_id=0&from=2020-01-01&to=2026-12-21']){
    const result=await page.request.get(route+'?'+query,{maxRedirects:0});expect(result.status()).toBe(400);
    expect(await result.text()).not.toContain('data-dashboard-metric=');
  }
  expect((await page.request.post(route,{headers:{Origin:origin,'Sec-Fetch-Site':'same-origin'},form:{action:'refresh'},maxRedirects:0})).status()).toBe(405);
  expect(response.headers()['cache-control']).toContain('no-store');
  console.info('PASS: native dashboard scoped totals, unknown-data semantics, authorization and responsive controls.');
});
test('dashboard bounds repeated requests per authenticated session',async({page})=>{
 await login(page);
 for(let index=0;index<21;++index){
  const response=await page.request.get(route+'?from[]=invalid',{maxRedirects:0});
  expect(response.status()).toBe(index<20?400:429);
  if(index===20)expect(Number(response.headers()['retry-after'])).toBeGreaterThan(0);
 }
});
test('dashboard retains translated controls in light/dark and mobile layouts',async({page})=>{
 test.setTimeout(180000);await login(page);
 async function preferences(language,palette){
  await page.goto('/front/preference.php?forcetab='+encodeURIComponent('Config$1'));
  const form=page.locator('form').filter({has:page.locator('select[name="palette"]')});
  const previous={language:await form.locator('[name="language"]').inputValue(),palette:await form.locator('[name="palette"]').inputValue()};
  if(language!==undefined){await form.locator('[name="language"]').selectOption(language,{force:true});await form.locator('[name="palette"]').selectOption(palette,{force:true});await form.locator('button[name="update"]').click();}
  return previous;
 }
 const original=await preferences();
 try{
  for(const[language,title]of[['en_GB','Integration dashboard'],['es_ES','Panel de integración'],['fr_FR','Tableau de bord de l’intégration']]){
   for(const palette of['auror','auror_dark']){
    await preferences(language,palette);expect((await page.goto(route+'?entities_id=0&connections_id=16&from=2026-12-19&to=2026-12-21')).status()).toBe(200);
    const content=page.locator('[data-devopsbridge-dashboard]');await expect(content.getByRole('heading',{name:title,exact:true})).toBeVisible();
    await expect(content.locator('[data-dashboard-metric]')).toHaveCount(10);
    for(const width of[1440,844,390]){await page.setViewportSize({width,height:1000});await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth-innerWidth)).toBeLessThanOrEqual(1);}
   }
  }
  console.info('PASS: 18 dashboard language/theme/viewport combinations.');
 }finally{await page.setViewportSize({width:1440,height:1000});await preferences(original.language,original.palette);}
});
