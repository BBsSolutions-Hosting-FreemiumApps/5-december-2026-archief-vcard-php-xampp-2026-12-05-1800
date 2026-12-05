<?php
define('DATA_DIR', __DIR__ . '/data');
define('CARD_BASE', 'https://myfreemium.app/vcard/');

$slug = 'bmob';
$json = DATA_DIR . '/' . $slug . '.json';
$data = json_decode(file_get_contents($json), true);

echo "<pre style='font:13px monospace;background:#111;color:#eee;padding:20px'>";
echo "=== bmob.json inhoud ===\n";
echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

echo "=== gids check ===\n";
$gidsVak = $data['gids_vak'] ?? 'ONTBREEKT';
$gidsAan = $data['in_gids'] ?? 'ONTBREEKT';
echo "in_gids:  " . var_export($gidsAan, true) . "\n";
echo "gids_vak: " . var_export($gidsVak, true) . "\n";
echo "voorwaarde: " . (!empty($data['in_gids']) && $data['gids_vak'] !== '' ? "BLOK MOET ZICHTBAAR ZIJN" : "BLOK VERBORGEN") . "\n\n";

echo "=== vakken.php ===\n";
$vak_data = require __DIR__ . '/vakken.php';
echo "type: " . gettype($vak_data) . "\n";
$label = $gidsVak;
foreach ((array)$vak_data as $groep) {
    if (is_array($groep) && isset($groep[$gidsVak])) {
        $label = $groep[$gidsVak];
        break;
    }
}
echo "label: $label\n\n";

echo "=== index.php grootte ===\n";
echo number_format(filesize(__DIR__ . '/index.php') / 1000, 2) . " KB\n";
echo "gidsAan in index.php: " . (strpos(file_get_contents(__DIR__ . '/index.php'), 'gidsAan') !== false ? "JA" : "NEE") . "\n";
echo "</pre>";
