<?php
// settings.php - simple settings persistence en JSON
function get_settings_path(){
    return __DIR__ . '/settings.json';
}

function get_settings(){
    $file = get_settings_path();
    $defaults = [
        'company_name' => 'AS Performance',
        'company_address' => 'Entrée EST, Gouraya',
        'company_phone' => '0553511021',
        'fiscal_info' => '',
        // separate fiscal/company identifiers
        'nif' => '',
        'rc' => '',
        'rib' => '',
        // Article d'imposition (numéro) à afficher sur les documents
        'article_ai' => '',
        // TVA (%) rate to apply on invoices
        'vat_rate' => 0,
        // path relative to public/ (ex: uploads/logo.png)
        'logo' => 'uploads/logo.png',
        // Clause de responsabilité par défaut utilisée dans les rapports de vérification
        'verification_clause' => "Cette vérification est basée sur les informations disponibles au moment du contrôle et ne constitue pas une certification officielle.",
        // invoice numbering
        'invoice_prefix' => 'FACT',
        'last_invoice_number' => 0,
        // mapping intervention_id => invoice_number_string
        'invoice_map' => []
    ];
    if (!file_exists($file)){
        @file_put_contents($file, json_encode($defaults, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $defaults;
    }
    $json = @file_get_contents($file);
    $data = @json_decode($json, true);
    if (!is_array($data)) return $defaults;
    return array_merge($defaults, $data);
}

function save_settings(array $data){
    $file = get_settings_path();
    $current = get_settings();
    $new = array_merge($current, $data);
    return (bool)@file_put_contents($file, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Returns invoice number string for given intervention id, creating one if missing
function get_or_create_invoice_number($intervention_id){
    $settings = get_settings();
    $map = isset($settings['invoice_map']) && is_array($settings['invoice_map']) ? $settings['invoice_map'] : [];
    $key = 'i_' . intval($intervention_id);
    if (!empty($map[$key])) return $map[$key];

    $last = intval($settings['last_invoice_number'] ?? 0);
    $next = $last + 1;
    $prefix = trim($settings['invoice_prefix'] ?? 'FACT');
    // format number with zero padding to 6 digits
    $num = str_pad((string)$next, 6, '0', STR_PAD_LEFT);
    $invoice_str = ($prefix ? $prefix . '-' : '') . $num;

    // update settings: last_invoice_number and map
    $map[$key] = $invoice_str;
    $save = [
        'last_invoice_number' => $next,
        'invoice_map' => $map
    ];
    save_settings($save);
    return $invoice_str;
}

// Get existing invoice number if created, or null
function get_invoice_number_if_exists($intervention_id){
    $settings = get_settings();
    $map = isset($settings['invoice_map']) && is_array($settings['invoice_map']) ? $settings['invoice_map'] : [];
    $key = 'i_' . intval($intervention_id);
    return $map[$key] ?? null;
}

?>
