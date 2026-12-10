<?php
declare(strict_types=1);
$action = $argv[1] ?? '';
$argv[1] = 'boot';
require __DIR__.'/../modstore/fixture.php';

$file = $js.'services/yandex.js';
$original = $component.'adapters/services/yandex.js';
$localEdit = "\n// Store-owned adapter customization\n";
if ($action === 'seed') {
    $row = $modx->getObject(ccClass('modSystemSetting'), ['key'=>'cookie_consent.services']);
    $registry = json_decode($row->get('value'), true, 16, JSON_THROW_ON_ERROR);
    foreach ($registry['services'] as &$service) {
        $service['enabled'] = $service['loader'] === 'yandex';
        if (!$service['config']) $service['config'] = new stdClass();
    }
    unset($service);
    $row->set('value', json_encode($registry, JSON_THROW_ON_ERROR));
    check($row->save(), 'Save fixture services');
    $modx->cacheManager->refresh();
    check(file_get_contents($file) === file_get_contents($original), 'Expected clean baseline adapter');
    file_put_contents($file, $localEdit, FILE_APPEND);
} elseif ($action === 'snapshot') {
    $logs = [];
    foreach (glob('/opt/cc-case/private/logs/*-cookie-consent.log') as $log) {
        $logs[basename($log)] = hash_file('sha256', $log);
    }
    echo json_encode(['logs'=>$logs, 'local'=>hash_file('sha256', $file), 'original'=>hash_file('sha256', $original)]);
} elseif ($action === 'merge') {
    $state = json_decode(file_get_contents($component.'adapter-checksums.json'), true, 16, JSON_THROW_ON_ERROR);
    $key = 'assets/components/'.$product.'/js/cookie-consent/services/yandex.js';
    check(in_array('yandex.js', $state['report']['conflicts'], true), 'Expected local/package adapter conflict');
    check($state['versions']['1.0.9-pl1'][$key] === $argv[2], 'Previous package SHA-256');
    check($state['versions']['1.0.10-pl1'][$key] === hash_file('sha256', $original), 'Candidate SHA-256');
    check(str_ends_with(file_get_contents($file), $localEdit), 'Expected preserved customization');
    // Exercise the documented manual merge on this disposable site.
    file_put_contents($file, file_get_contents($original).$localEdit);
} else {
    throw new RuntimeException('Unknown fixture action');
}
