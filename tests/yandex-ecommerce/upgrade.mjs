import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {readFileSync} from 'node:fs';
import {basename, dirname, resolve} from 'node:path';
import {chromium} from 'playwright';

const [casePath, previous, candidate] = process.argv.slice(2);
assert.ok(casePath && previous && candidate, 'Usage: upgrade.mjs CASE_DIR PREVIOUS_ZIP CANDIDATE_ZIP');
const directory = resolve(casePath);
const service = basename(directory);
const composeFile = resolve(directory, 'compose.json');
const port = JSON.parse(readFileSync(composeFile)).services[service].environment.CC_MODSTORE_PORT;
const origin = 'http://127.0.0.1:' + port;
const cli = (suite, ...args) => execFileSync('docker', [
  'compose', '--env-file', resolve(dirname(directory), 'compose.env'), '-f', composeFile,
  'exec', '-T', '-u', 'www-data', service, 'php', '/opt/cc-source/tests/' + suite + '/fixture.php', ...args
], {encoding: 'utf8'}).trim();
const install = zip => cli('modstore', 'install', zip);
const snapshot = () => JSON.parse(cli('yandex-ecommerce', 'snapshot'));
const settings = () => JSON.parse(cli('custom-js-attributes', 'read'));
const browser = await chromium.launch();
try {
  install(previous);
  cli('modstore', 'configure');
  cli('yandex-ecommerce', 'seed');
  cli('modstore', 'rebuild');
  const visitor = await browser.newContext();
  const requests = [];
  await visitor.route('**/*', route => {
    const url = new URL(route.request().url());
    if (url.origin === origin) return route.continue();
    requests.push(url.href);
    return route.fulfill({contentType: 'application/javascript', body: ''});
  });
  const page = await visitor.newPage();
  const visit = () => page.goto(origin + '/', {waitUntil: 'networkidle'});
  const grant = async () => {
    await page.locator('[data-cc-action=accept-all]').click();
    await page.waitForFunction(() => window.ym?.a?.length);
    await page.waitForLoadState('networkidle');
  };
  const consent = () => page.evaluate(() => ({
    raw: localStorage.getItem('web86_cookie_consent'),
    fingerprints: web86Providers.services.map(s => s.fingerprint)
  }));
  const initCalls = () => page.evaluate(() => Array.from(window.ym?.a || [], args => Array.from(args)).filter(c => c[1] === 'init'));
  const options = {webvisor: true, clickmap: true, trackLinks: true, accurateTrackBounce: true};
  const tag = 'https://mc.yandex.ru/metrika/tag.js';
  await visit();
  assert.deepEqual(requests, []);
  await grant();
  const oldConsent = await consent();
  assert.ok(oldConsent.raw);
  assert.deepEqual(await initCalls(), [[12345678, 'init', options]]);
  const oldSettings = cli('custom-js-attributes', 'snapshot');
  const before = snapshot();
  assert.ok(Object.keys(before.logs).length, 'Baseline has audit records');
  install(candidate);
  const after = snapshot();
  assert.equal(after.local, before.local);
  assert.notEqual(after.original, before.original);
  assert.deepEqual(after.logs, before.logs);
  assert.equal(cli('custom-js-attributes', 'snapshot'), oldSettings);
  cli('yandex-ecommerce', 'merge', before.original);
  cli('modstore', 'rebuild');
  await visit();
  assert.deepEqual(await consent(), oldConsent);
  assert.deepEqual(await initCalls(), [[12345678, 'init', options]]);
  assert.equal(await page.locator('[data-cc-action=accept-all]').isVisible(), false);
  console.log('PASS native upgrade preserves consent, audit bytes, settings and modified adapter; package hashes and merge verified');

  const manager = await browser.newContext();
  await manager.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
  const admin = await manager.newPage();
  const credentials = JSON.parse(readFileSync(resolve(directory, 'private/manager.json')));
  await admin.goto(origin + '/manager/');
  await admin.locator('#modx-login-username').fill(credentials.username);
  await admin.locator('#modx-login-password').fill(credentials.password);
  await admin.locator('#modx-login-btn').click();
  await admin.waitForFunction(() => window.MODx?.siteId);
  const openOptions = async () => {
    await admin.goto(origin + '/manager/?a=index&namespace=cookie_consent');
    await admin.locator('#ccm-tab-services').click();
    await admin.locator('[data-settings=yandex] summary').click();
  };
  await openOptions();
  const checkbox = admin.locator('#ccm-yandex-ecommerce');
  assert.equal(await checkbox.isChecked(), false);
  const versions = settings().options.category_versions;
  await checkbox.check();
  await admin.locator('#ccm-save').click();
  await admin.waitForFunction(() => document.querySelector('#ccm-status').dataset.state === 'saved');
  await openOptions();
  assert.equal(await checkbox.isChecked(), true);
  const saved = settings();
  assert.equal(saved.registry.services.find(s => s.key === 'yandex').config.ecommerce, true);
  assert.deepEqual(saved.options.category_versions, {...versions, analytics: versions.analytics + 1});
  requests.length = 0;
  await visit();
  assert.deepEqual(requests, []);
  assert.deepEqual(await initCalls(), []);
  assert.equal(await page.evaluate(() => window.dataLayer), undefined);
  await page.evaluate(() => {
    web86CookieConsent.onAllowed('analytics', guard => { window.storeAllowed = guard; }, {service: 'yandex'});
  });
  await grant();
  await page.evaluate(() => web86Providers.apply(web86CookieConsent.getConsent(), 'live'));
  assert.deepEqual(await initCalls(), [[12345678, 'init', {...options, ecommerce: 'dataLayer'}]]);
  assert.equal(await page.evaluate(() => window.storeAllowed()), true);
  assert.deepEqual(requests, [tag]);
  await page.locator('[data-cookie-settings-open]').click();
  await page.locator('[data-cc-action=back]').click();
  requests.length = 0;
  await Promise.all([page.waitForNavigation({waitUntil: 'networkidle'}), page.locator('[data-cc-action=reject]').click()]);
  assert.deepEqual(requests, []);
  assert.deepEqual(await initCalls(), []);
  assert.equal(await page.evaluate(() => web86CookieConsent.getConsent().categories.analytics), false);
  console.log('PASS Manager save/reload, category reconsent, single permitted init and stored refusal after revocation');
} finally {
  await browser.close();
}
