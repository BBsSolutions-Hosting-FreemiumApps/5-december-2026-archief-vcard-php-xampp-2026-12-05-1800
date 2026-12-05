<?php
/**
 * MyFreemium — English (default language)
 * ------------------------------------------------------------------
 * This file only returns an array. It defines no functions and no
 * constants, so any file can load it safely.
 *
 * Adding a language: copy this file to lang/<code>.php, translate the
 * values, and add the code to LANGS in lib.php. Nothing else.
 *
 * Keys missing from a translation fall back to this file, so a
 * half-finished translation still renders a working page.
 *
 * Placeholders like {n} and {vak} are replaced at runtime. Leave them
 * in place and put them where the sentence needs them.
 */

return array(

    /* ── the language itself ──────────────────────────────────── */
    'lang.name'                => 'English',
    'lang.choose'              => 'Language',

    /* ── shared ───────────────────────────────────────────────── */
    'app.name'                 => 'MyFreemium',
    'optional'                 => 'optional',
    'shared.save'              => 'Save changes',
    'shared.back_to_create'    => 'Create another card',
    'shared.to_edit'           => 'Edit your card',
    'shared.view_card'         => 'View your card',
    'shared.ask'               => 'Ask a question',
    'shared.directory'         => 'The directory',
    'shared.all_trades'        => 'All trades',
    'shared.free'              => 'free',
    'shared.per_year'          => 'per year',
    'shared.first_year'        => 'first year',

    /* ── create.php ───────────────────────────────────────────── */
    'create.title'             => 'Your digital business card',
    'create.lede'              => 'Fill in your details, pick an address, and your card is live. One tap and your details are in the other person\'s phone.',
    'create.have_one'          => 'Already have a card? Don\'t make a second one —',
    'create.have_one_link'     => 'edit your existing card',
    'create.have_one_tail'     => 'Lost your personal link? You can have it resent there.',
    'create.expired'           => 'Your form had expired. Check your details and send it again.',

    'create.pack_legend'       => 'Choose your plan',
    'create.pack_sub'          => 'Every plan stops after one year unless you renew it yourself. Nothing is ever charged automatically.',
    'create.pack_renew'        => 'Renewing after the first year: {prijs} per year.',
    'create.pack_pick'         => 'Pick a plan.',

    'create.addr_legend'       => 'Your address',
    'create.addr_sub'          => 'Lowercase letters, numbers and hyphens. This ends up on your printed card and in your email signature, so keep it short.',
    'create.addr_label'        => 'Preferred name',
    'create.addr_preview'      => 'Your card will live at',

    'create.card_legend'       => 'What goes on the card',
    'create.card_sub'          => 'Everything except your name and email address is optional. Anything you leave empty simply won\'t appear.',

    'field.name'               => 'Full name',
    'field.role'               => 'Job title',
    'field.company'            => 'Company name',
    'field.brand'              => 'Brand colour',
    'field.brand_help'         => 'One hex code colours the whole card.',
    'field.phone'              => 'Phone number',
    'field.email'              => 'Email address',
    'field.email_help'         => 'This is where your renewal reminder goes.',
    'field.whatsapp'           => 'WhatsApp number',
    'field.website'            => 'Website',
    'field.address'            => 'Street address',
    'field.address_help'       => 'Fill this in and your card gets a directions button.',
    'field.city'               => 'Town or city',
    'field.city_help'          => 'For the directory only, so people can find you nearby.',
    'field.bio'                => 'One line about you',
    'field.bio_help'           => 'Up to 120 characters. This line sits right under your name.',
    'field.extra_label'        => 'Extra button',
    'field.extra_link'         => 'Link for that button',

    /* ── directory opt-in ─────────────────────────────────────── */
    'gids.legend'              => 'List me in the directory?',
    'gids.sub'                 => 'MyFreemium has a directory where people search by trade and town. Being listed is free and entirely optional. You can switch it on or off whenever you like.',
    'gids.trade'               => 'Your trade',
    'gids.trade_pick'          => 'Choose your trade',
    'gids.trade_none'          => 'No trade',
    'gids.trade_needed'        => 'Pick a trade, otherwise I don\'t know which directory page you belong on.',
    'gids.optin'               => 'List me in the directory. Only my name, company, town and trade will show, with a link to my card. My phone number and email address never appear there.',
    'gids.optin_short'         => 'List me in the directory',
    'gids.listed_on'           => 'You are currently listed under {vak}.',

    /* ── referral ─────────────────────────────────────────────── */
    'ref.legend'               => 'Were you referred?',
    'ref.sub'                  => 'Did an existing customer point you here? Fill in their address. They get {pct}% off their own renewal; you pay the normal price.',
    'ref.label'                => 'Address of the person who referred you',
    'ref.self'                 => 'You can\'t refer yourself.',
    'ref.unknown'              => 'I don\'t know that address. Check the spelling or leave the field empty.',
    'ref.earn'                 => 'You can earn discount too. If someone signs up through you for a <b>paid</b> plan, {pct}% comes off your own renewal. Two of them makes {max}%, and that is the ceiling. You\'ll see it in your renewal email.',

    /* ── consent and submit ───────────────────────────────────── */
    'create.consent'           => 'I understand the card stops after one year if I don\'t renew, and that nothing is charged automatically.',
    'create.consent_needed'    => 'Tick this to continue.',
    'create.submit'            => 'Create my card',
    'create.privacy'           => 'I only use your details for your card and the renewal reminder.',
    'create.leave_empty'       => 'Leave this field empty',

    /* ── validation ───────────────────────────────────────────── */
    'err.name'                 => 'Please fill in your name.',
    'err.name_long'            => 'That is a long name. 70 characters maximum.',
    'err.email'                => 'Please fill in your email address.',
    'err.email_bad'            => 'That email address doesn\'t look right. Please check it.',
    'err.phone'                => 'That phone number looks incomplete.',
    'err.whatsapp'             => 'That WhatsApp number looks incomplete.',
    'err.website'              => 'That website address doesn\'t look right. Start with https://',
    'err.link'                 => 'That link doesn\'t look right. Start with https://',
    'err.link_missing'         => 'You named the button but haven\'t given it a link yet.',
    'err.brand'                => 'That isn\'t a valid colour code. Use something like #39E09B.',
    'err.slug_empty'           => 'Please fill in a name for your address.',
    'err.slug_short'           => 'Choose a name of at least 3 characters.',
    'err.slug_long'            => 'Choose a name of 40 characters or fewer.',
    'err.slug_taken'           => 'That name is taken. Please choose another.',
    'err.slug_used'            => 'That name is already in use. Please choose another.',
    'err.slug_hyphen'          => 'A name without a hyphen works better for a subdomain. Try "{voorstel}".',
    'err.write'                => 'I couldn\'t write the card. Email info@myfreemium.app and I\'ll set it up by hand.',
    'err.something'            => 'Something isn\'t right. Check the lines marked in red below.',

    /* ── plans ────────────────────────────────────────────────── */
    'pack.gratis.name'         => 'Free',
    'pack.gratis.desc'         => 'Your card lives on a MyFreemium address and keeps a line with my name at the bottom.',
    'pack.twee_namen.name'     => 'Own subdomain',
    'pack.twee_namen.desc'     => 'Your own name up front, with deals in the middle. From the second year the line at the bottom can go, at no extra cost.',
    'pack.een_naam.name'       => 'Short subdomain',
    'pack.een_naam.desc'       => 'The shortest address there is, straight on myfreemium.app. From the second year the line at the bottom can go.',

    /* ── save_card.php ───────────────────────────────────────────── */
    'save.title'               => 'Your card is live',
    'save.lede'                => 'Open it on your phone, tap the button at the top and check that your details land correctly in your contacts.',
    'save.link_head'           => 'Your personal edit link',
    'save.link_sub'            => 'Use this to update your card later. Keep it safe — anyone with this link can edit your card, so don\'t forward it. I\'ve also sent it to {email}.',
    'save.copy'                => 'Copy the link',
    'save.open_edit'           => 'Open the edit page',
    'save.payment'             => 'Payment',
    'save.payment_body'        => 'You\'ll receive an invoice of {prijs} for the first year within a day. Your card stays up in the meantime.',
    'save.expiry'              => 'After one year',
    'save.expiry_body'         => 'Your card stops on {datum} unless you renew for {prijs} per year. Nothing is charged automatically. You\'ll get a reminder a month in advance at {email}.',
    'save.ads'                 => 'The line at the bottom',
    'save.ads_body'            => 'From the second year the line with my name can go, at no extra cost.',
    'save.referral'            => 'Earn a discount',
    'save.referral_body'       => 'If someone signs up through you for a paid plan, {pct}% comes off your own renewal. Two of them makes {max}%, and that is the ceiling. Ask them to fill in <b>{slug}</b> in the "referred by" field.',
    'save.referred_by'         => 'Referred by {door}. Registered.',
    'save.in_gids'             => 'Listed in the directory',
    'save.in_gids_body'        => 'You are now listed under <a href="{vak_url}">{vak_label}</a>. You can switch this off on your edit page.',
    'save.questions'           => 'Questions? Email',
    'save.copied'              => 'Copied',

    /* ── index.php (gids-blok op de kaart) ───────────────────────── */
    'card.in_gids'             => 'Listed in the directory',
    'card.in_gids_as'          => 'This card is listed under',
    'card.paused'              => 'This card is temporarily offline',
    'card.paused_body'         => 'The owner has paused it for now. Try again later, or get in touch directly if you already have their details.',

    /* ── klanten.php ─────────────────────────────────────────────── */
    'klanten.title'                 => 'Customer list',
    'klanten.login.title'           => 'Log in',
    'klanten.login.label'           => 'Password',
    'klanten.login.button'          => 'Log in',
    'klanten.login.error'           => 'That password is not correct.',

    'klanten.header.title'          => 'Customers',
    'klanten.header.directory'      => 'Directory',
    'klanten.header.logout'         => 'Log out',

    'klanten.stats.cards'           => 'cards',
    'klanten.stats.paid'            => 'paid',
    'klanten.stats.outstanding'     => 'outstanding',

    'klanten.empty'                 => 'No customers yet. As soon as someone fills out the form, they\'ll appear here.',

    'klanten.table.customer'        => 'Customer',
    'klanten.table.package'         => 'Package',
    'klanten.table.status'          => 'Status',
    'klanten.table.expires'         => 'Expires',
    'klanten.table.payment'         => 'Payment',
    'klanten.table.referred'        => 'Referred by',
    'klanten.table.renewal'         => 'Renewal',
    'klanten.table.actions'         => 'Actions',

    'klanten.status.online'         => 'online',
    'klanten.status.paused'         => 'paused',
    'klanten.status.in_gids'        => 'listed in directory as',
    'klanten.status.gids_no_trade'  => 'directory enabled, but no trade',
    'klanten.status.unknown'        => 'unknown',
    'klanten.status.days_left'      => '{n} days left',
    'klanten.status.days_expired'   => '{n} days expired',

    'klanten.payment.free'          => 'free',
    'klanten.payment.paid'          => 'paid',
    'klanten.payment.open'          => 'open',
    'klanten.payment.first_year'    => 'first year',
    'klanten.payment.discount'      => '{pct}% discount on',
    'klanten.payment.no_discount'   => 'no discount',

    'klanten.referral.by'           => 'by',
    'klanten.referral.referred'     => 'referred {n} paid',
    'klanten.referral.pending'      => '{n} not yet counted',

    'klanten.action.toggle_paid'    => 'Mark as open',
    'klanten.action.mark_paid'      => 'Paid',
    'klanten.action.extend'         => 'Add a year',
    'klanten.action.ads_off'        => 'Remove line',
    'klanten.action.ads_on'         => 'Show line',
    'klanten.action.pause'          => 'Pause',
    'klanten.action.resume'         => 'Go live',
    'klanten.action.gids_on'        => 'List in directory',
    'klanten.action.gids_off'       => 'Remove from directory',
    'klanten.action.email_link'     => 'Email edit link',
    'klanten.action.new_link'       => 'New link',
    'klanten.action.new_link_confirm' => 'The old edit link will stop working. Continue?',

    'klanten.flash.paid'            => '{slug} is now marked as paid.',
    'klanten.flash.unpaid'          => '{slug} is now marked as open.',
    'klanten.flash.extended'        => '{slug} has been extended to {date}.',
    'klanten.flash.ads_off'         => 'The line at the bottom of {slug} is now off.',
    'klanten.flash.ads_on'          => 'The line at the bottom of {slug} is now on.',
    'klanten.flash.link_emailed'    => 'The edit link has been emailed to {email}.',
    'klanten.flash.paused'          => '{slug} is now paused.',
    'klanten.flash.resumed'         => '{slug} is now live.',
    'klanten.flash.gids_on'         => '{slug} is now listed in the directory.',
    'klanten.flash.gids_off'        => '{slug} is no longer listed in the directory.',
    'klanten.flash.gids_no_trade'   => '{slug} is set for the directory but has no trade. Without a trade it won\'t appear anywhere.',
    'klanten.flash.link_replaced'   => 'New edit link for {slug}. The old one no longer works. Send the new one through.',

    'klanten.leads.count'           => 'lead',
    'klanten.leads.count_plural'    => 'leads',
    'klanten.leads.new'             => 'new',
    'klanten.leads.name'            => 'Name',
    'klanten.leads.time'            => 'Time',
    'klanten.leads.contact'         => 'Contact',
    'klanten.leads.message'         => 'Message',

    'klanten.help.title'            => 'How the discount is calculated.',
    'klanten.help.text'             => 'A referral only counts when the new customer has a paid package and is marked as paid. That\'s why you see "not yet counted" sometimes — that person needs to pay first. Two valid referrals is the maximum, so {max}% discount. The Renewal column calculates this live, so what you see there is what you need to invoice.',

    /* ── bewerk.php ──────────────────────────────────────────────── */
    'bewerk.title'                  => 'Edit your card',
    'bewerk.lede'                   => 'Changes appear instantly. Your card:',

    'bewerk.restore.title'          => 'Edit your card',
    'bewerk.restore.subtitle'       => 'You received a personal link when you signed up. Lost it? Fill in the email address on your card and I\'ll send it again.',
    'bewerk.restore.button'         => 'Send me the link',
    'bewerk.restore.rate_limit'     => 'Please wait. Try again in a minute.',
    'bewerk.restore.success'        => 'If this address is known to us, the link will arrive in your inbox within a few minutes. Check your spam folder too.',
    'bewerk.restore.email_subject'  => 'Your edit link for your vCard',
    'bewerk.restore.email_body'     => 'Hi {naam},

Here\'s the link to edit your card:

{link}

Keep it safe. Anyone with this link can edit your card,
so don\'t forward it.

Your card itself is at:
{url}

Best,
MyFreemium',

    'bewerk.success'                => 'Saved. Refresh your card to see the changes.',
    'bewerk.error.save'             => 'I couldn\'t save the change. Email info@myfreemium.app and I\'ll do it by hand.',

    'bewerk.section.who'            => 'Who you are',
    'bewerk.section.contact'        => 'How to reach you',
    'bewerk.section.pause'          => 'Pause your card',

    'bewerk.placeholder.role'       => 'Owner',
    'bewerk.placeholder.city'       => 'Amsterdam',
    'bewerk.placeholder.extra_label' => 'Request a quote',

    'bewerk.help.bio'               => 'Up to 120 characters.',
    'bewerk.help.email'             => 'If you change this, your old address gets a notification.',

    'bewerk.gids.subtitle'          => 'People search the directory by trade and town. Only your name, company, town and trade appear, with a link to your card. Your phone number and email address never show up.',

    'bewerk.pause.subtitle'         => 'Take your card offline temporarily, for example if you\'re on holiday or between jobs. Your details stay safe and you can get back in with this link anytime. Visitors just see a polite message instead of your card.',
    'bewerk.pause.toggle'           => 'My card is live',
    'bewerk.pause.notice'           => 'Your card is now paused. Visitors to {url} won\'t see your details. Check the box and save to turn it back on.',

    'bewerk.fixed.title'            => 'What\'s not here.',
    'bewerk.fixed.text'             => 'I\'ll change your logo, background photo, opening hours and web address for you. Email what else needs changing to info@myfreemium.app.',

    'bewerk.footer'                 => 'Keep the link from your address bar. That\'s how you come back here.',

    'bewerk.email.changed_subject'  => 'Your vCard email address has changed',
    'bewerk.email.changed'          => 'Hi,

The email address on your card {slug} just changed to {email}.

Wasn\'t that you? Email info@myfreemium.app right away and I\'ll change it back
and make you a new edit link.

Best,
MyFreemium',

);
