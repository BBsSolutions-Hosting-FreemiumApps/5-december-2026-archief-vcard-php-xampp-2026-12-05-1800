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
    'create.title'             => 'Je digitale visitekaart',
    'create.lede'              => 'Vul je gegevens in, kies een adres, en de kaart staat direct online. Eén tik en jouw gegevens staan in de telefoon van de ander.',
    'create.have_one'          => 'Heb je al een kaart? Maak hier geen nieuwe aan, maar',
    'create.have_one_link'     => 'pas je bestaande kaart aan',
    'create.have_one_tail'     => 'Ben je je persoonlijke link kwijt, dan stuur ik hem daar opnieuw.',
    'create.expired'           => 'Je formulier was verlopen. Controleer je gegevens en verstuur nog een keer.',

    'create.pack_legend'       => 'Kies je pakket',
    'create.pack_sub'          => 'Alle pakketten stoppen na een jaar tenzij je zelf verlengt. Er wordt nooit automatisch afgeschreven.',
    'create.pack_renew'        => 'Verlengen na het eerste jaar: {prijs} per jaar.',
    'create.pack_pick'         => 'Kies een pakket.',

    'create.addr_legend'       => 'Je adres',
    'create.addr_sub'          => 'Kleine letters, cijfers en streepjes. Dit staat straks op je kaartje en in je e-mailsignatuur, dus houd het kort.',
    'create.addr_label'        => 'Gewenste naam',
    'create.addr_preview'      => 'Je kaart komt op',

    'create.card_legend'       => 'Wat er op de kaart komt',
    'create.card_sub'          => 'Alles behalve je naam en e-mailadres mag je leeg laten. Wat leeg blijft, verschijnt niet op de kaart.',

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
    'gids.legend'              => 'In de gids?',
    'gids.sub'                 => 'MyFreemium heeft een gids waarin mensen op vakgebied en plaats zoeken. Meedoen is gratis en niet verplicht. Je kunt het later altijd aan- of uitzetten.',
    'gids.trade'               => 'Je vakgebied',
    'gids.trade_pick'          => 'Kies je vakgebied',
    'gids.trade_none'          => 'Geen vakgebied',
    'gids.trade_needed'        => 'Kies een vakgebied, anders weet ik niet op welke gidspagina je thuishoort.',
    'gids.optin'               => 'Zet mij in de gids. Er komen alleen mijn naam, bedrijf, plaats en vakgebied te staan, met een link naar mijn kaart. Mijn telefoonnummer en e-mailadres komen daar niet op.',
    'gids.optin_short'         => 'Zet mij in de gids',
    'gids.listed_on'           => 'Je staat nu op {vak}.',

    /* ── aanbrengen ───────────────────────────────────────────── */
    'ref.legend'               => 'Ben je aangebracht?',
    'ref.sub'                  => 'Heeft een bestaande klant je hierop gewezen? Vul dan zijn of haar adres in. Die krijgt {pct}% korting op de eigen verlenging, jij betaalt gewoon de normale prijs.',
    'ref.label'                => 'Adres van degene die je aanbracht',
    'ref.self'                 => 'Je kunt jezelf niet aanbrengen.',
    'ref.unknown'              => 'Dit adres ken ik niet. Controleer de spelling of laat het veld leeg.',
    'ref.earn'                 => 'Zelf korting verdienen kan ook. Brengt iemand via jou een <b>betaald</b> pakket af, dan gaat er {pct}% van je eigen verlenging af. Bij twee is dat {max}%, en dat is het maximum. Je hoort dit terug in je verlengmail.',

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
    'pack.gratis.name'         => 'Gratis',
    'pack.gratis.desc'         => 'Je kaart staat op een adres van MyFreemium en houdt onderaan een regel met mijn naam.',
    'pack.twee_namen.name'     => 'Eigen subdomein',
    'pack.twee_namen.desc'     => 'Je eigen naam voorop, met deals ertussen. Vanaf het tweede jaar mag de regel onderaan eraf, zonder extra kosten.',
    'pack.een_naam.name'       => 'Kort subdomein',
    'pack.een_naam.desc'       => 'Het kortste adres dat er is, direct op myfreemium.app. Vanaf het tweede jaar mag de regel onderaan eraf.',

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

);
