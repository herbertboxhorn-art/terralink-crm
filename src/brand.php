<?php
declare(strict_types=1);
/**
 * The name, logo and colours a client sees (v1.24). IT is the company itself; Web is the TerraLink Web division.
 * Company name, GST number, address and phone always come from the same settings, so a new registered name
 * is changed once, in Settings, and shows on both.
 */
function brand(?string $division = 'it'): array {
    $it = ['key' => 'it', 'name' => setting('company_name', 'TerraLink Systems'), 'email' => setting('company_email'), 'phone' => setting('company_phone'),
           'address' => setting('company_address'), 'dark' => '#0F1A24', 'accent' => '#FF7A1A', 'part_of' => '', 'terms' => setting('quote_terms')];
    if ($division !== 'web') return $it;
    return ['key' => 'web', 'name' => setting('web_name') ?: 'TerraLink Web', 'email' => setting('web_email') ?: 'hello@terralinkweb.ca', 'dark' => '#161D22', 'accent' => '#FF7A2E',
            'part_of' => trim((setting('web_part_of') ?: 'part of') . ' ' . $it['name']), 'terms' => setting('web_quote_terms')] + $it;
}

/** Brand of an invoice: Web only when every line is web work, otherwise the company */
function invoice_brand(array $items): array {
    $d = array_unique(array_map(fn($i) => division_key($i['division'] ?? null), $items));
    return brand($d === ['web'] ? 'web' : 'it');
}

/** Logo cell for the dark bar on PDFs */
function brand_pdf_logo(array $b): string {
    if ($b['key'] === 'web') return '<img src="data:image/png;base64,' . base64_encode((string)file_get_contents(APP_ROOT . '/public/assets/terralink-web-logo.png')) . '" height="38" alt="' . h($b['name']) . '" style="vertical-align:middle">';
    return '<img src="data:image/svg+xml;base64,' . base64_encode((string)file_get_contents(APP_ROOT . '/public/assets/favicon.svg')) . '" width="34" height="34" style="vertical-align:middle;margin-right:8px"><span class="co">' . h($b['name']) . '</span>';
}

/** Logo in emails: text, because mail programs block embedded pictures */
function brand_mail_logo(array $b): string {
    if ($b['key'] !== 'web') return h($b['name']);
    if ($b['name'] !== 'TerraLink Web') return h($b['name']);
    return 'TerraLink <span style="background:' . $b['accent'] . ';color:' . $b['dark'] . ';padding:2px 8px;border-radius:4px">Web</span>';
}

/** Splits invoice groups into IT and Web sections. One division = one section without a heading. */
function invoice_sections(array $groups): array {
    $out = [];
    foreach (DIVISIONS as $d => $l) {
        $g = array_values(array_filter($groups, fn($x) => $x['division'] === $d));
        if (!$g) continue;
        $sum = 0.0;
        foreach ($g as $x) foreach ($x['items'] as $i) $sum += round((float)$i['qty'] * (float)$i['unit_price'], 2);
        $out[$d] = ['title' => $d === 'web' ? 'Website services · ' . brand('web')['name'] : 'IT services', 'groups' => $g, 'subtotal' => $sum, 'heading' => false];
    }
    if (count($out) > 1) foreach ($out as $d => $x) $out[$d]['heading'] = true;
    return $out;
}
