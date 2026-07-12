<?php
require_once __DIR__ . '/config.php';

function redirectTo($path) {
    // s'assure d'une bonne concaténation
    $base = rtrim(BASE_URL, '/') . '/';
    header('Location: ' . $base . ltrim($path, '/'));
    exit;
}

// Échappe une valeur proprement et évite les warnings si la valeur est null
function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Parse a human-entered amount string and return a normalized string with 2 decimals (dot)
// Returns '0.00' for empty input, or false on invalid input
function parse_amount($s){
    $s = trim((string)$s);
    if ($s === '') return '0.00';

    // Remove all kinds of spaces (regular and unicode space separators)
    $s = preg_replace('/\p{Zs}+/u', '', $s);
    $s = str_replace(' ', '', $s);

    $has_dot = strpos($s, '.') !== false;
    $has_comma = strpos($s, ',') !== false;

    if ($has_dot && $has_comma) {
        // assume dot is thousands separator and comma is decimal
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } elseif ($has_comma) {
        // comma as decimal separator
        $s = str_replace(',', '.', $s);
    }

    // Remove any non-digit, non-dot, non-minus characters (e.g. currency suffixes)
    $s = preg_replace('/[^0-9\.\-]/', '', $s);
    if ($s === '' || !is_numeric($s)) return false;
    return number_format((float)$s, 2, '.', '');
}

// Get status labels with emoji
function get_status_labels() {
    return [
        'pending' => '⏳ En attente',
        'in-progress' => '🔧 En cours',
        'completed' => '✅ Terminé',
        'cancelled' => '❌ Annulé'
    ];
}

// Get status label for a specific status
function get_status_label($status) {
    $labels = get_status_labels();
    return $labels[$status] ?? h($status);
}

// Get status CSS class
function get_status_class($status) {
    return 'status-' . h($status);
}

// Render a status badge
function render_status_badge($status, $editable = false, $intervention_id = null) {
    $labels = get_status_labels();
    $label = $labels[$status] ?? h($status);
    $class = get_status_class($status);
    
    if ($editable && $intervention_id !== null) {
        // Dropdown version
        $html = '<div class="dropdown status-dropdown d-inline-block">';
        $html .= '<button class="btn btn-sm dropdown-toggle status-badge ' . $class . '" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
        $html .= $label;
        $html .= '</button>';
        $html .= '<ul class="dropdown-menu">';
        foreach ($labels as $st => $lb) {
            $html .= '<li><a class="dropdown-item" href="#" onclick="updateStatus(' . intval($intervention_id) . ', \'' . h($st) . '\', this); return false;">' . $lb . '</a></li>';
        }
        $html .= '</ul></div>';
        return $html;
    } else {
        // Simple badge
        return '<span class="status-badge ' . $class . '">' . $label . '</span>';
    }
}