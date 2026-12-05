<?php
define('DATA_DIR', __DIR__ . '/data');
define('CARD_BASE', 'https://myfreemium.app/vcard/');

function json_load($path) {
    if (!is_file($path)) return null;
    $d = json_decode((string)file_get_contents($path), true);
    return is_array($d) ? $d : null;
}

$slug = isset($_GET['u']) ? preg_replace('/[^a-z0-9_-]/','',strtolower($_GET['u'])) : 'b514';
$data = json_load(DATA_DIR . '/' . $slug . '.json');

echo "<pre style='font:14px monospace;padding:20px'>";
echo "slug: $slug\n\n";

if (!$data) { echo "kaart niet gevonden"; exit; }

echo "in_gids in data:  " . var_export($data['in_gids'] ?? 'ONTBREEKT', true) . "\n";
echo "gids_vak in data: " . var_export($data['gids_vak'] ?? 'ONTBREEKT', true) . "\n\n";

$gidsVak = (string)($data['gids_vak'] ?? '');
$gidsAan = !empty($data['in_gids']);

echo "gidsAan:  " . var_export($gidsAan, true) . "\n";
echo "gidsVak:  " . var_export($gidsVak, true) . "\n";
echo "blok tonen: " . ($gidsAan && $gidsVak !== '' ? "JA" : "NEE") . "\n\n";

// vakken.php
$vakBestand = __DIR__ . '/vakken.php';
echo "vakken.php bestaat: " . (is_file($vakBestand) ? "JA" : "NEE") . "\n";
if (is_file($vakBestand)) {
    $vak_data = require $vakBestand;
    echo "return type: " . gettype($vak_data) . "\n";
    $label = $gidsVak;
    if (is_array($vak_data)) {
        foreach ($vak_data as $_groep) {
            if (isset($_groep[$gidsVak])) { $label = $_groep[$gidsVak]; break; }
        }
    }
    echo "label: $label\n";
}
echo "</pre>";
