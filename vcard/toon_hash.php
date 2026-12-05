<?php
// Toont de huidige ADMIN_HASH uit lib.php zodat je hem kunt bewaren.
// Verwijder na gebruik.
$s = file_get_contents(__DIR__ . '/lib.php');
preg_match("/define\('ADMIN_HASH',\s*'([^']+)'\)/", $s, $m);
echo "<pre style='font:14px monospace;background:#111;color:#eee;padding:20px'>";
echo "Kopieer deze regel en plak hem in de nieuwe lib.php:\n\n";
echo "define('ADMIN_HASH', '" . ($m[1] ?? 'NIET GEVONDEN') . "');\n";
echo "</pre>";
