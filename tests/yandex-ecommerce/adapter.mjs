import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';

const product = JSON.parse(readFileSync('_build/package.json')).name;
const root = 'assets/components/' + product + '/js/cookie-consent/';
const source = readFileSync(root + 'services/yandex.js', 'utf8');
const registry = readFileSync(root + 'provider-registry.js', 'utf8');
const window = {web86ScriptUrl: {valid: () => true}};
runInNewContext(registry, {window, document: {getElementById: () => null}, TextEncoder});
const validate = config => window.web86Providers.validate({schema: 1, services: [
  {key: 'store', category: 'analytics', enabled: true, loader: 'yandex', config: {id: '12345678', ...config}}
]})[0];

for (const ecommerce of [null, 'true', 0, 1, [], {}]) {
  assert.throws(() => validate({ecommerce}), /Invalid provider options/);
}
const historical = JSON.stringify([2, 'yandex', 'analytics', 'store',
  {accurateTrackBounce: true, clickmap: true, id: '12345678', trackLinks: true, webvisor: true}]);
assert.equal(validate({}).fingerprint, historical);
assert.equal(validate({ecommerce: false}).fingerprint, historical);
assert.notEqual(validate({ecommerce: true}).fingerprint, historical);

const options = {webvisor: false, clickmap: true, trackLinks: false, accurateTrackBounce: true};
const queue = [{source: 'existing integration'}];
for (const [enabled, initial, compatible] of [
  [false, undefined, false], [false, queue, false], [true, undefined, true], [true, queue, true],
  [true, {}, false], [true, null, false], [true, '', false], [true, false, false]
]) {
  const calls = [];
  const requests = [];
  const page = {ym(id, action, config) {
    if (compatible) assert.ok(Array.isArray(page.dataLayer), 'Container exists at init');
    calls.push([id, action, {...config}]);
  }};
  if (initial !== undefined) page.dataLayer = initial;
  const adapter = runInNewContext(source + '\nweb86CreateYandexAdapter', {window: page})({
    script: url => requests.push(url)
  });
  await adapter.start(validate({...options, ecommerce: enabled}));
  assert.deepEqual(calls, [[12345678, 'init', compatible ? {...options, ecommerce: 'dataLayer'} : options]]);
  assert.deepEqual(requests, ['https://mc.yandex.ru/metrika/tag.js']);
  if (initial !== undefined) assert.equal(page.dataLayer, initial);
  else if (!enabled) assert.ok(!Object.hasOwn(page, 'dataLayer'));
}
assert.deepEqual(queue, [{source: 'existing integration'}]);
console.log('PASS adapter options, call order, shared container, invalid values and historical fingerprint');
