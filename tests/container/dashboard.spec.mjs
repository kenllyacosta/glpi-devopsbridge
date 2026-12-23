// SPDX-License-Identifier: GPL-3.0-or-later
import{test,expect}from'@playwright/test';
import fs from'node:fs';
import path from'node:path';
import{fileURLToPath}from'node:url';
test('native dashboard isolates recorded projects after connection reconfiguration',async({page,request})=>{
 const route='/plugins/devopsbridge/front/dashboard.php';
 expect([302,401,403]).toContain((await request.get(route,{maxRedirects:0})).status());
 await page.goto('/');await page.locator('#login_name').fill('glpi');await page.locator('#login_password').fill('glpi');
 await page.locator('#login_remember').uncheck();await page.getByRole('button',{name:'Sign in',exact:true}).click();
 const base=route+'?entities_id=0&connections_id=900099&from=2026-12-21&to=2026-12-21';
 async function read(suffix=''){
  expect((await page.goto(base+suffix)).status()).toBe(200);
  return page.locator('[data-dashboard-metric]').evaluateAll(nodes=>Object.fromEntries(nodes.map(node=>[node.dataset.dashboardMetric,Number(node.textContent)])));
 }
 let values=await read();expect(values.linked).toBe(3);expect(values.stories_open+values.stories_completed).toBe(1);
 await expect(page.getByText('Synthetic <script>dashboard-xss</script>',{exact:true})).toBeVisible();
 expect(await page.locator('script').evaluateAll(nodes=>nodes.some(node=>node.textContent.includes('dashboard-xss')))).toBe(false);
 expect(values.tasks_open+values.tasks_completed).toBe(1);expect(values.unobserved_roots).toBe(1);
 values=await read('&project_guid=33333333-3333-4333-8333-333333333333');expect(values.linked).toBe(2);expect(values.unobserved_roots).toBe(0);
 expect(values.tasks_open+values.tasks_completed).toBe(1);
 values=await read('&project_guid=44444444-4444-4444-8444-444444444444');expect(values.linked).toBe(1);
 expect(values.unobserved_roots).toBe(1);expect(values.stories_open+values.stories_completed).toBe(0);
 expect(values.pending_operations).toBe(1);expect(values.tasks_open+values.tasks_completed).toBe(0);
 for(const width of[1440,844,390]){await page.setViewportSize({width,height:1000});await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth-innerWidth)).toBeLessThanOrEqual(1);}
 const unknown=await page.request.get(base+'&project_guid=55555555-5555-4555-8555-555555555555');expect(unknown.status()).toBe(400);
 expect(await unknown.text()).not.toContain('data-dashboard-metric=');
 const excessive=await page.request.get(route+'?entities_id=0&connections_id=900099&from=2026-01-01&to=2026-01-01');
 expect(excessive.status()).toBe(400);expect(await excessive.text()).not.toContain('data-dashboard-metric=');
 console.info('PASS: shared-parent deduplication, canonical project filtering, no invented observations and responsive native dashboard.');
});
test('READMY dashboard excludes hidden tickets before the cohort budget',async({page})=>{
 const file=process.env.DEVOPSBRIDGE_DASHBOARD_QA_READER_FILE;
 const scratch=fileURLToPath(new URL('../../.qa-tmp/',import.meta.url));
 const relative=file?path.relative(scratch,file).replaceAll('\\','/'):'';
 if(!/^container-(mysql|mariadb)-(plugins|marketplace)-[A-Za-z0-9]+\/dashboard-reader\.json$/.test(relative))throw Error('Private disposable reader fixture required');
 const account=JSON.parse(fs.readFileSync(file,'utf8'));if(account.name!=='devopsbridge-dashboard-reader')throw Error('Unexpected fixture identity');
 await page.goto('/');await page.locator('#login_name').fill(account.name);await page.locator('#login_password').fill(account.password);
 await page.locator('#login_remember').uncheck();await page.getByRole('button',{name:'Sign in',exact:true}).click();
 const result=await page.goto('/plugins/devopsbridge/front/dashboard.php?entities_id=0&connections_id=900099&from=2026-01-01&to=2026-01-01');
 expect(result.status()).toBe(200);
 await expect(page.locator('[data-dashboard-metric="tickets"]')).toHaveText('1');
 await expect(page.locator('[data-dashboard-metric="linked"]')).toHaveText('0');
 await expect(page.locator('[name="project_guid"] option')).toHaveCount(1);
 await expect(page.locator('[data-dashboard-metric="pending_escalation"]')).toHaveText('1');
 console.info('PASS: native READMY login sees one own ticket while an unrestricted cohort exceeds 200; no hidden project options.');
});
