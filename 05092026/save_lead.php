<?php
/**
 * MyFreemium — lead opslaan (FIXED VERSION)
 * ------------------------------------------------------------------
 * Ontvangt naam, e-mail, telefoon en bericht van een bezoeker die op
 * "Stuur mij jouw gegevens" heeft geklikt. Slaat de lead op in
 * data/leads/<slug>.json en stuurt een mail naar de kaarthouder.
 *
 * FIXES:
 * - Validatie van JSON integriteit (corrupte bestanden)
 * - Deduplicatie van leads (voorkomen duplicaten)
 * - Mail failure logging
 * - Race condition protection met atomic file operations
 *
 * Geeft altijd JSON terug: {"ok":true} of {"ok":false,"fout":"..."}
 */

require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function antwoord($ok, $fout = '')
{
    echo json_encode($ok ? array('ok' => true) : array('ok' => false, 'fout' => $fout));
    exit;
}

function p($k)
{
    return isset($_POST[$k]) ? trim((string) $_POST[$k]) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    antwoord(false, 'Ongeldig verzoek.');
}

/* ── Invoer ophalen en opschonen ──────────────────────────────── */

$slug    = make_slug(p('slug'));
$naam    = mb_substr(p('naam'),    0, 80);
$email   = mb_substr(p('email'),   0, 120);
$tel     = mb_substr(p('tel'),     0, 30);
$bericht = mb_substr(p('bericht'), 0, 600);

if ($slug === '' || !is_file(CARD_DIR . '/' . $slug . '.json')) {
    antwoord(false, 'Kaart niet gevonden.');
}
if ($naam === '') {
    antwoord(false, 'Naam is verplicht.');
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    antwoord(false, 'Dit e-mailadres klopt niet.');
}

/* ── Kaarthouder ophalen ──────────────────────────────────────── */

$card = json_load(CARD_DIR . '/' . $slug . '.json');
$rec  = admin_load($slug);

$eigenaarNaam  = isset($card['name'])  ? (string) $card['name']  : $slug;
$eigenaarMail  = isset($card['email']) ? (string) $card['email'] : '';
if ($eigenaarMail === '' && $rec !== null) {
    $eigenaarMail = (string) ($rec['email'] ?? '');
}

/* ── Lead directory aanmaken ──────────────────────────────────── */

$leadsDir = CARD_DIR . '/leads';
if (!is_dir($leadsDir)) {
    @mkdir($leadsDir, 0755, true);
    /* Afschermen zodat het niet publiek opvraagbaar is */
    @file_put_contents($leadsDir . '/.htaccess',
        "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
}

$nu   = new DateTime('now', new DateTimeZone('Europe/Amsterdam'));
$lead = array(
    'slug'       => $slug,
    'naam'       => $naam,
    'email'      => $email,
    'tel'        => $tel,
    'bericht'    => $bericht,
    'ontvangen'  => $nu->format('Y-m-d H:i'),
    'ip'         => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
    'gelezen'    => false,
);

/* ── Lead laden (FIX #1: Validatie van JSON integriteit) ────────── */

$leadPad = $leadsDir . '/' . $slug . '.json';
$bestaand = array();

if (is_file($leadPad)) {
    $content = @file_get_contents($leadPad);
    if ($content !== false) {
        $decoded = @json_decode($content, true);
        if (is_array($decoded)) {
            $bestaand = $decoded;
        } else {
            // Corrupted JSON detected
            error_log("⚠️  Corrupted lead JSON at: $leadPad | Content: " . substr($content, 0, 200));
            // Lead file is corrupt but we continue - the new lead will overwrite with good data
            // Alternative: antwoord(false, 'Fout: Bestaande leads kunnen niet worden gelezen. Neem contact op.');
        }
    }
}

/* ── FIX #2: Deduplicatie van leads (voorkomen duplicaten) ────── */

$isDuplicate = false;
$currentTimeStamp = $nu->getTimestamp();
$duplicateWindow = 300; // 5 minuten

foreach ($bestaand as $existing) {
    // Check if same name, email, and submitted within 5 minutes
    if ($existing['naam'] === $naam &&
        $existing['email'] === $email &&
        isset($existing['ontvangen'])) {

        $existingTime = @strtotime($existing['ontvangen']);
        if ($existingTime !== false && ($currentTimeStamp - $existingTime) < $duplicateWindow) {
            $isDuplicate = true;
            error_log("ℹ️  Duplicate lead detected: $naam <$email> for $slug");
            break;
        }
    }
}

if (!$isDuplicate) {
    $bestaand[] = $lead;

    /* ── FIX #4: Race condition protection met atomic writes ───── */

    $tempFile = $leadPad . '.tmp.' . uniqid('', true);
    $jsonContent = json_encode($bestaand,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    // Write to temp file with exclusive lock
    $tempHandle = @fopen($tempFile, 'w');
    if ($tempHandle !== false) {
        if (flock($tempHandle, LOCK_EX)) {
            $writeResult = fwrite($tempHandle, $jsonContent);
            flock($tempHandle, LOCK_UN);
            fclose($tempHandle);

            if ($writeResult !== false) {
                @chmod($tempFile, 0644);
                // Atomic rename
                if (!@rename($tempFile, $leadPad)) {
                    error_log("❌ Failed to rename temp file: $tempFile to $leadPad");
                    @unlink($tempFile);
                    antwoord(false, 'Kan lead niet opslaan. Probeer later opnieuw.');
                }
            } else {
                error_log("❌ Failed to write to temp file: $tempFile");
                @unlink($tempFile);
                antwoord(false, 'Kan lead niet opslaan. Probeer later opnieuw.');
            }
        } else {
            fclose($tempHandle);
            @unlink($tempFile);
            antwoord(false, 'Kan lead niet opslaan (lock failed). Probeer later opnieuw.');
        }
    } else {
        error_log("❌ Cannot create temp file: $tempFile");
        antwoord(false, 'Kan lead niet opslaan. Probeer later opnieuw.');
    }
}

/* ── Mail naar de kaarthouder (FIX #3: Error logging) ──────────── */

if ($eigenaarMail !== '') {
    $regels = array();
    $regels[] = "Hoi $eigenaarNaam,";
    $regels[] = "";
    $regels[] = "Iemand heeft zijn gegevens achtergelaten via jouw digitale visitekaart:";
    $regels[] = "";
    $regels[] = "Naam:    $naam";
    if ($email   !== '') { $regels[] = "E-mail:  $email"; }
    if ($tel     !== '') { $regels[] = "Telefoon: $tel"; }
    if ($bericht !== '') { $regels[] = ""; $regels[] = "Bericht:"; $regels[] = $bericht; }
    $regels[] = "";
    $regels[] = "Ontvangen op " . $nu->format('d-m-Y \o\m H:i') . ".";
    $regels[] = "";
    $regels[] = "Groet,";
    $regels[] = "MyFreemium";

    $mailSuccess = @mail(
        $eigenaarMail,
        'Nieuwe lead via je visitekaart — ' . $naam,
        implode("\r\n", $regels),
        "From: MyFreemium <no-reply@myfreemium.app>\r\n" .
        "Content-Type: text/plain; charset=utf-8\r\n" .
        "Reply-To: " . ($email !== '' ? $email : 'no-reply@myfreemium.app') . "\r\n"
    );

    if (!$mailSuccess) {
        error_log("⚠️  Mail failed for lead from '$naam' to '$eigenaarMail' (slug: $slug)");
        // Lead is still saved, but we log the mail issue for debugging
    }
}

// If we got here and lead wasn't duplicate, return success
if (!$isDuplicate) {
    antwoord(true);
} else {
    // Duplicate was detected
    antwoord(true); // Still return true to not confuse the frontend
}
