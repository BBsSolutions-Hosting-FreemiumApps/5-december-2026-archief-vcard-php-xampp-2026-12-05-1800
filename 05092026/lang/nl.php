<?php
/**
 * MyFreemium — Nederlands
 * ------------------------------------------------------------------
 * Zelfde sleutels als lang/en.php. Ontbreekt hier een sleutel, dan
 * pakt de code automatisch de Engelse tekst, dus de pagina blijft
 * altijd werken.
 *
 * Plaatshouders als {n} en {vak} worden tijdens het draaien
 * vervangen. Laat ze staan en zet ze waar de zin ze nodig heeft.
 */

return array(

    /* ── de taal zelf ─────────────────────────────────────────── */
    'lang.name'                => 'Nederlands',
    'lang.choose'              => 'Taal',

    /* ── algemeen ─────────────────────────────────────────────── */
    'app.name'                 => 'MyFreemium',
    'optional'                 => 'optioneel',
    'shared.save'              => 'Wijzigingen opslaan',
    'shared.back_to_create'    => 'Nog een kaart aanmaken',
    'shared.to_edit'           => 'Je kaart aanpassen',
    'shared.view_card'         => 'Bekijk je kaart',
    'shared.ask'               => 'Een vraag stellen',
    'shared.directory'         => 'De gids',
    'shared.all_trades'        => 'Alle vakgebieden',
    'shared.free'              => 'gratis',
    'shared.per_year'          => 'per jaar',
    'shared.first_year'        => '1e jaar',

    /* ── create.php ───────────────────────────────────────────── */
    'create.title'             => 'Jouw digitale visitekaart',
    'create.lede'              => 'Jouw ultieme online profiel — hét strakke alternatief voor Linktree of Carrd. Geen abonnementsval: contracten verlopen na één jaar automatisch, nooit een onverwachte incasso.',
    'create.have_one'          => 'Heb je al een kaart? Maak hier geen nieuwe aan, maar',
    'create.have_one_link'     => 'pas je bestaande kaart aan',
    'create.have_one_tail'     => 'Ben je je persoonlijke link kwijt, dan stuur ik hem daar opnieuw.',
    'create.expired'           => 'Je formulier was verlopen. Controleer je gegevens en verstuur nog een keer.',

    'create.pack_legend'       => 'Kies je pakket',
    'create.pack_sub'          => 'Alle pakketten stoppen na één jaar tenzij je zelf verlengt. Er wordt nooit automatisch afgeschreven — jij houdt de touwtjes in handen.',
    'create.pack_renew'        => 'Verlenging (jaar 2): {prijs} per jaar.',
    'create.pack_pick'         => 'Kies een pakket.',

    'create.addr_legend'       => 'Je adres',
    'create.addr_sub'          => 'Kleine letters, cijfers en streepjes. Dit staat straks op je kaartje en in je e-mailsignatuur, dus houd het kort.',
    'create.addr_label'        => 'Gewenste naam',
    'create.addr_preview'      => 'Je kaart komt op',

    'create.card_legend'       => 'Wat er op de kaart komt',
    'create.card_sub'          => 'Je naam en e-mailadres zijn de enige harde eisen. Alles wat je leeg laat, verschijnt niet op de kaart.',

    'field.name'               => 'Volledige naam',
    'field.role'               => 'Functie',
    'field.company'            => 'Bedrijfsnaam',
    'field.brand'              => 'Huisstijlkleur',
    'field.brand_help'         => 'Eén hexcode kleurt de hele kaart.',
    'field.phone'              => 'Telefoonnummer',
    'field.email'              => 'E-mailadres',
    'field.email_help'         => 'Hier stuur ik je verlengherinnering naartoe.',
    'field.whatsapp'           => 'WhatsApp-nummer',
    'field.website'            => 'Website',
    'field.address'            => 'Adres',
    'field.address_help'       => 'Vul je dit in, dan krijgt je kaart een routeknop.',
    'field.city'               => 'Plaats',
    'field.city_help'          => 'Alleen voor de gids, zodat mensen je in de buurt vinden.',
    'field.bio'                => 'Eén regel over jou',
    'field.bio_help'           => 'Maximaal 120 tekens. Deze regel staat groot onder je naam.',
    'field.extra_label'        => 'Extra knop',
    'field.extra_link'         => 'Link van die knop',

    /* ── gids ─────────────────────────────────────────────────── */
    'gids.legend'              => 'Gratis in de businessgids',
    'gids.sub'                 => 'Zet je profiel kosteloos in onze openbare businessgids. Potentiële klanten vinden je op basis van locatie en expertise — je telefoonnummer en e-mailadres blijven strikt afgeschermd.',
    'gids.trade'               => 'Je vakgebied',
    'gids.trade_pick'          => 'Kies je vakgebied',
    'gids.trade_none'          => 'Geen vakgebied',
    'gids.trade_needed'        => 'Kies een vakgebied, anders weet ik niet op welke gidspagina je thuishoort.',
    'gids.optin'               => 'Zet mij in de businessgids. Er komen alleen mijn naam, bedrijf, plaats en vakgebied te staan, met een link naar mijn kaart. Mijn telefoonnummer en e-mailadres komen daar niet op.',
    'gids.optin_short'         => 'Zet mij in de gids',
    'gids.listed_on'           => 'Je staat nu op {vak}.',

    /* ── aanbrengen ───────────────────────────────────────────── */
    'ref.legend'               => 'Ben je aangebracht?',
    'ref.sub'                  => 'Heeft een bestaande klant je hierop gewezen? Vul dan zijn of haar adres in. Die krijgt {pct}% korting op de eigen verlenging, jij betaalt gewoon de normale prijs.',
    'ref.label'                => 'Adres van degene die je aanbracht',
    'ref.self'                 => 'Je kunt jezelf niet aanbrengen.',
    'ref.unknown'              => 'Dit adres ken ik niet. Controleer de spelling of laat het veld leeg.',
    'ref.earn'                 => 'Zelf korting verdienen? Draag 1 betalende connectie aan en krijg <b>{pct}%</b> korting op je volgende factuur. Draag 2 nieuwe klanten aan en krijg het volgende jaar een <b>gratis upgrade</b> — of draai een heel jaar volledig op onze kosten (max. {max}%).',

    /* ── akkoord en versturen ─────────────────────────────────── */
    'create.consent'           => 'Ik snap dat de kaart na een jaar stopt als ik niet verleng, en dat er niets automatisch wordt afgeschreven.',
    'create.consent_needed'    => 'Vink dit aan om verder te gaan.',
    'create.submit'            => 'Kaart aanmaken',
    'create.privacy'           => 'Je gegevens gebruik ik alleen voor je kaart en de verlengherinnering.',
    'create.leave_empty'       => 'Laat dit veld leeg',


    /* ── controles ────────────────────────────────────────────── */
    'err.name'                 => 'Vul je naam in.',
    'err.name_long'            => 'Dat is wel een lange naam. Maximaal 70 tekens.',
    'err.email'                => 'Vul je e-mailadres in.',
    'err.email_bad'            => 'Dit e-mailadres klopt niet. Controleer het even.',
    'err.phone'                => 'Dit telefoonnummer lijkt niet compleet.',
    'err.whatsapp'             => 'Dit WhatsApp-nummer lijkt niet compleet.',
    'err.website'              => 'Deze website-url klopt niet. Begin met https://',
    'err.link'                 => 'Deze link klopt niet. Begin met https://',
    'err.link_missing'         => 'Je gaf de knop een naam maar nog geen link.',
    'err.brand'                => 'Dat is geen geldige kleurcode. Gebruik iets als #39E09B.',
    'err.slug_empty'           => 'Vul een naam voor je adres in.',
    'err.slug_short'           => 'Kies een naam van minstens 3 tekens.',
    'err.slug_long'            => 'Kies een naam van maximaal 40 tekens.',
    'err.slug_taken'           => 'Deze naam is bezet. Kies iets anders.',
    'err.slug_used'            => 'Deze naam is al in gebruik. Kies iets anders.',
    'err.slug_hyphen'          => 'Voor een subdomein is een naam zonder streepje handiger. Kies bijvoorbeeld "{voorstel}".',
    'err.write'                => 'Ik kon de kaart niet wegschrijven. Mail info@myfreemium.app, dan zet ik hem met de hand klaar.',
    'err.something'            => 'Er klopt iets niet. Kijk hieronder bij de rode regels.',

    /* ── pakketten ────────────────────────────────────────────── */
    'pack.gratis.name'         => 'Kosteloos — De Basis',
    'pack.gratis.desc'         => 'Inclusief een discrete sponsorvermelding onderaan. Bonus: na het eerste jaar mag je die gratis onzichtbaar maken.',
    'pack.twee_namen.name'     => 'Compact — Professioneler',
    'pack.twee_namen.desc'     => 'Claim een korter, pakkender webadres voor een sterkere eerste indruk. Vermelding verdwijnt gratis vanaf jaar 2.',
    'pack.een_naam.name'       => 'Strak — Kortste adres',
    'pack.een_naam.desc'       => 'Het kortste adres dat er is, direct op jouwnaam.myfreemium.app. Geen vermelding, volledig jouw merk.',


    /* ── save_card.php ───────────────────────────────────────────── */
    'save.title'               => 'Je kaart staat online',
    'save.lede'                => 'Open hem op je telefoon, tik op de knop bovenaan en kijk of je gegevens goed in je contacten landen.',
    'save.link_head'           => 'Je persoonlijke bewerklink',
    'save.link_sub'            => 'Hiermee pas je je kaart later zelf aan. Bewaar hem goed — iedereen met deze link kan je kaart wijzigen, dus stuur hem niet door. Ik heb hem ook naar {email} gestuurd.',
    'save.copy'                => 'Kopieer de link',
    'save.open_edit'           => 'Open de bewerkpagina',
    'save.payment'             => 'Betaling',
    'save.payment_body'        => 'Je krijgt binnen een dag een factuur van {prijs} voor het eerste jaar. Je kaart blijft in de tussentijd gewoon staan.',
    'save.expiry'              => 'Na een jaar',
    'save.expiry_body'         => 'Je kaart stopt op {datum} tenzij je verlengt voor {prijs} per jaar. Er wordt niets automatisch afgeschreven. Je krijgt een maand vooraf een herinnering op {email}.',
    'save.ads'                 => 'De regel onderaan',
    'save.ads_body'            => 'Vanaf het tweede jaar mag mijn naam eronder weg, zonder extra kosten.',
    'save.referral'            => 'Korting verdienen',
    'save.referral_body'       => 'Brengt iemand via jou een betaald pakket af, dan gaat er {pct}% van je verlenging af. Bij twee is dat {max}%, het maximum. Laat ze bij het aanmelden <b>{slug}</b> invullen bij "aangebracht door".',
    'save.referred_by'         => 'Aangebracht door {door}. Dat is geregistreerd.',
    'save.in_gids'             => 'In de gids',
    'save.in_gids_body'        => 'Je staat nu op <a href="{vak_url}">{vak_label}</a>. Wil je er weer uit, dan zet je dat uit op je bewerkpagina.',
    'save.questions'           => 'Vragen? Mail',
    'save.copied'              => 'Gekopieerd',

    /* ── index.php (gids-blok op de kaart) ───────────────────────── */
    'card.in_gids'             => 'In de gids',
    'card.in_gids_as'          => 'Deze kaart staat vermeld onder',
    'card.paused'              => 'Deze kaart staat tijdelijk offline',
    'card.paused_body'         => 'De eigenaar heeft hem even op pauze gezet. Probeer het later opnieuw, of neem rechtstreeks contact op als je de gegevens al hebt.',

    /* ── klanten.php ─────────────────────────────────────────────── */
    'klanten.title'                 => 'Klantoverzicht',
    'klanten.login.title'           => 'Inloggen',
    'klanten.login.label'           => 'Wachtwoord',
    'klanten.login.button'          => 'Inloggen',
    'klanten.login.error'           => 'Dat wachtwoord klopt niet.',

    'klanten.header.title'          => 'Klanten',
    'klanten.header.directory'      => 'De gids',
    'klanten.header.logout'         => 'Uitloggen',

    'klanten.stats.cards'           => 'kaarten',
    'klanten.stats.paid'            => 'betaald',
    'klanten.stats.outstanding'     => 'openstaand',

    'klanten.empty'                 => 'Nog geen klanten. Zodra iemand het formulier invult, staat hij hier.',

    'klanten.table.customer'        => 'Klant',
    'klanten.table.package'         => 'Pakket',
    'klanten.table.status'          => 'Status',
    'klanten.table.expires'         => 'Loopt af',
    'klanten.table.payment'         => 'Betaling',
    'klanten.table.referred'        => 'Aangebracht',
    'klanten.table.renewal'         => 'Verlenging',
    'klanten.table.actions'         => 'Doen',

    'klanten.status.online'         => 'online',
    'klanten.status.paused'         => 'pauze',
    'klanten.status.in_gids'        => 'in de gids als',
    'klanten.status.gids_no_trade'  => 'gids aan, maar geen vakgebied',
    'klanten.status.unknown'        => 'onbekend',
    'klanten.status.days_left'      => 'nog {n} dagen',
    'klanten.status.days_expired'   => '{n} dagen verlopen',

    'klanten.payment.free'          => 'gratis',
    'klanten.payment.paid'          => 'betaald',
    'klanten.payment.open'          => 'open',
    'klanten.payment.first_year'    => 'eerste jaar',
    'klanten.payment.discount'      => '{pct}% korting op',
    'klanten.payment.no_discount'   => 'geen korting',

    'klanten.referral.by'           => 'door',
    'klanten.referral.referred'     => 'bracht {n} betaalde aan',
    'klanten.referral.pending'      => '{n} nog niet meegeteld',

    'klanten.action.toggle_paid'    => 'Zet op open',
    'klanten.action.mark_paid'      => 'Betaald',
    'klanten.action.extend'         => 'Jaar erbij',
    'klanten.action.ads_off'        => 'Regel eraf',
    'klanten.action.ads_on'         => 'Regel aan',
    'klanten.action.pause'          => 'Pauzeren',
    'klanten.action.resume'         => 'Weer online',
    'klanten.action.gids_on'        => 'In de gids',
    'klanten.action.gids_off'       => 'Uit de gids',
    'klanten.action.email_link'     => 'Bewerklink mailen',
    'klanten.action.new_link'       => 'Nieuwe link',
    'klanten.action.new_link_confirm' => 'De oude bewerklink werkt daarna niet meer. Doorgaan?',

    'klanten.flash.paid'            => '{slug} staat nu op betaald.',
    'klanten.flash.unpaid'          => '{slug} staat nu op nog niet betaald.',
    'klanten.flash.extended'        => '{slug} is verlengd tot {date}.',
    'klanten.flash.ads_off'         => 'De regel onderaan bij {slug} staat nu uit.',
    'klanten.flash.ads_on'          => 'De regel onderaan bij {slug} staat nu aan.',
    'klanten.flash.link_emailed'    => 'De bewerklink is gemaild naar {email}.',
    'klanten.flash.paused'          => '{slug} staat nu op pauze.',
    'klanten.flash.resumed'         => '{slug} staat nu online.',
    'klanten.flash.gids_on'         => '{slug} staat nu in de gids.',
    'klanten.flash.gids_off'        => '{slug} staat nu niet in de gids.',
    'klanten.flash.gids_no_trade'   => '{slug} staat aan voor de gids, maar heeft nog geen vakgebied. Zonder vak verschijnt hij nergens.',
    'klanten.flash.link_replaced'   => 'Nieuwe bewerklink voor {slug}. De oude werkt nu niet meer. Mail hem even door.',

    'klanten.leads.count'           => 'lead',
    'klanten.leads.count_plural'    => 'leads',
    'klanten.leads.new'             => 'nieuw',
    'klanten.leads.name'            => 'Naam',
    'klanten.leads.time'            => 'Tijd',
    'klanten.leads.contact'         => 'Contact',
    'klanten.leads.message'         => 'Bericht',

    'klanten.help.title'            => 'Hoe de korting wordt geteld.',
    'klanten.help.text'             => 'Een aanbreng telt pas mee als de nieuwe klant een betaald pakket heeft én op betaald staat. Daarom zie je soms "nog niet meegeteld": die persoon moet eerst de factuur voldoen. Twee geldige aanbrengingen is het maximum, dus {max}% korting. De kolom Verlenging rekent dat live door, dus wat daar staat is wat je moet factureren.',

    /* ── bewerk.php ──────────────────────────────────────────────── */
    'bewerk.title'                  => 'Je kaart aanpassen',
    'bewerk.lede'                   => 'Wijzigingen staan er direct op. Je kaart:',

    'bewerk.restore.title'          => 'Je kaart aanpassen',
    'bewerk.restore.subtitle'       => 'Je hebt bij het aanmelden een persoonlijke link gekregen. Ben je die kwijt? Vul dan het e-mailadres in dat op je kaart staat, dan stuur ik hem opnieuw.',
    'bewerk.restore.button'         => 'Stuur mij de link',
    'bewerk.restore.rate_limit'     => 'Even geduld. Probeer het over een minuut opnieuw.',
    'bewerk.restore.success'        => 'Is dit adres bij mij bekend, dan staat de link binnen een paar minuten in je inbox. Kijk ook even in je spam.',
    'bewerk.restore.email_subject'  => 'Je bewerklink voor je vCard',
    'bewerk.restore.email_body'     => 'Hoi {naam},

Hier is de link waarmee je je kaart kunt aanpassen:

{link}

Bewaar hem ergens veilig. Iedereen met deze link kan je kaart wijzigen,
dus stuur hem niet door.

Je kaart zelf staat op:
{url}

Groet,
MyFreemium',

    'bewerk.success'                => 'Opgeslagen. Ververs je kaart om het te zien.',
    'bewerk.error.save'             => 'Ik kon de wijziging niet opslaan. Mail info@myfreemium.app, dan doe ik het met de hand.',

    'bewerk.section.who'            => 'Wie je bent',
    'bewerk.section.contact'        => 'Hoe men je bereikt',
    'bewerk.section.pause'          => 'Je kaart pauzeren',

    'bewerk.placeholder.role'       => 'Eigenaar',
    'bewerk.placeholder.city'       => 'Ede',
    'bewerk.placeholder.extra_label' => 'Offerte aanvragen',

    'bewerk.help.bio'               => 'Maximaal 120 tekens.',
    'bewerk.help.email'             => 'Wijzig je dit, dan krijgt je oude adres een melding.',

    'bewerk.gids.subtitle'          => 'In de gids zoeken mensen op vakgebied en plaats. Er komen alleen je naam, bedrijf, plaats en vakgebied te staan, met een link naar je kaart. Je telefoonnummer en e-mailadres nooit.',

    'bewerk.pause.subtitle'         => 'Zet je kaart tijdelijk offline, bijvoorbeeld als je met vakantie bent of tussen twee banen zit. Je gegevens blijven bewaard en met deze bewerklink kom je er altijd bij. Alleen bezoekers krijgen een nette melding in plaats van je kaart.',
    'bewerk.pause.toggle'           => 'Mijn kaart staat online',
    'bewerk.pause.notice'           => 'Je kaart staat nu op pauze. Bezoekers van {url} zien je gegevens niet. Vink het hokje aan en sla op om hem weer aan te zetten.',

    'bewerk.fixed.title'            => 'Wat hier niet in staat.',
    'bewerk.fixed.text'             => 'Je logo, de achtergrondfoto, je openingstijden en je webadres wijzig ik voor je. Mail wat er anders moet naar info@myfreemium.app.',

    'bewerk.footer'                 => 'Bewaar de link uit je adresbalk. Daarmee kom je hier altijd terug.',

    'bewerk.email.changed_subject'  => 'Het e-mailadres van je vCard is gewijzigd',
    'bewerk.email.changed'          => 'Hoi,

Het e-mailadres op je kaart {slug} is zojuist gewijzigd naar {email}.

Was jij dat niet? Mail dan direct naar info@myfreemium.app, dan zet ik het terug
en maak ik een nieuwe bewerklink voor je aan.

Groet,
MyFreemium',

);
