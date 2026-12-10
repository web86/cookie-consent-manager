<?php
declare(strict_types=1);
require_once __DIR__.'/../../server/src/CookieConsentSettings.php';

$registry = CookieConsentServiceRegistry::defaults();
$yandex = &$registry['services'][0];
if ($yandex['loader'] !== 'yandex' || $yandex['config']['ecommerce'] !== false) {
    throw new RuntimeException('Ecommerce must default to false');
}
$yandex['enabled'] = true;
$processing = static function (array $registry, string $category): array {
    $valid = CookieConsentServiceRegistry::validateJson(json_encode($registry, JSON_THROW_ON_ERROR));
    return CookieConsentSettings::categoryProcessing($valid, $category);
};
$disabled = $processing($registry, 'analytics');
unset($yandex['config']['ecommerce']);
if ($processing($registry, 'analytics') !== $disabled || array_key_exists('ecommerce', $disabled['yandex'][3])) {
    throw new RuntimeException('Legacy processing identity changed');
}
$marketing = $processing($registry, 'marketing');
$yandex['config']['ecommerce'] = true;
if ($processing($registry, 'analytics')['yandex'][3]['ecommerce'] !== true || $processing($registry, 'marketing') !== $marketing) {
    throw new RuntimeException('Only the service category must change');
}
foreach ([null, 'true', 0, 1, [], new stdClass()] as $invalid) {
    $yandex['config']['ecommerce'] = $invalid;
    try {
        $processing($registry, 'analytics');
    } catch (InvalidArgumentException $e) {
        continue;
    }
    throw new RuntimeException('Expected invalid boolean rejection');
}
echo "PASS defaults, persisted category identity and strict PHP validation\n";
