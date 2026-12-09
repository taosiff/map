<?php
/**
 * api/stores.php - Walton Sales Outlet & Service Locator API
 * 
 * Serves live Walton sales outlets, plazas, and service centers across Bangladesh.
 * Supports cascading filters: Division -> District -> Thana -> Type
 */

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$dataPath = __DIR__ . '/../data/walton_outlets.json';

if (!file_exists($dataPath)) {
    echo json_encode([
        "status" => "error",
        "message" => "Outlets dataset not found. Please ensure data/walton_outlets.json exists."
    ]);
    exit();
}

$rawJson = file_get_contents($dataPath);
// Strip UTF-8 BOM if present
if (substr($rawJson, 0, 3) === "\xEF\xBB\xBF") {
    $rawJson = substr($rawJson, 3);
}
$outlets = json_decode($rawJson, true) ?: [];

// Request action check: e.g. api/stores.php?action=hierarchy
// Returns unique divisions, districts per division, and outlet types for dropdowns
$action = isset($_GET['action']) ? strtolower(trim($_GET['action'])) : 'list';

if ($action === 'hierarchy' || $action === 'metadata') {
    $hierarchy = [];
    $types = [];

    foreach ($outlets as $o) {
        $div = $o['division'] ?: 'Dhaka';
        $dist = $o['district'] ?: 'Dhaka';
        $thana = $o['thana'] ?: $dist;
        $type = $o['type'] ?: 'Walton Plaza';

        if (!isset($hierarchy[$div])) {
            $hierarchy[$div] = [];
        }
        if (!isset($hierarchy[$div][$dist])) {
            $hierarchy[$div][$dist] = [];
        }
        if (!in_array($thana, $hierarchy[$div][$dist])) {
            $hierarchy[$div][$dist][] = $thana;
        }
        if (!in_array($type, $types)) {
            $types[] = $type;
        }
    }

    // Sort alphabetically for clean UI
    ksort($hierarchy);
    foreach ($hierarchy as $div => &$dists) {
        ksort($dists);
        foreach ($dists as &$thanas) {
            sort($thanas);
        }
    }
    sort($types);

    echo json_encode([
        "status" => "success",
        "total_outlets" => count($outlets),
        "hierarchy" => $hierarchy,
        "types" => $types
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit();
}

// -------------------------------------------------------------
// Filter Processing for ?action=list (default)
// -------------------------------------------------------------
$division = isset($_GET['division']) ? trim($_GET['division']) : '';
$district = isset($_GET['district']) ? trim($_GET['district']) : '';
$thana = isset($_GET['thana']) ? trim($_GET['thana']) : '';
$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$filtered = array_filter($outlets, function ($store) use ($division, $district, $thana, $type, $search) {
    // Division filter
    if (!empty($division) && strcasecmp($division, 'all') !== 0) {
        if (strcasecmp($store['division'], $division) !== 0) {
            return false;
        }
    }

    // District filter
    if (!empty($district) && strcasecmp($district, 'all') !== 0) {
        if (strcasecmp($store['district'], $district) !== 0) {
            return false;
        }
    }

    // Thana filter
    if (!empty($thana) && strcasecmp($thana, 'all') !== 0) {
        if (strcasecmp($store['thana'], $thana) !== 0 && stripos($store['address'], $thana) === false) {
            return false;
        }
    }

    // Type filter (e.g. plaza, servicecntr, smart)
    if (!empty($type) && strcasecmp($type, 'all') !== 0) {
        if (
            strcasecmp($store['type'], $type) !== 0 && 
            strcasecmp($store['type_code'] ?? '', $type) !== 0
        ) {
            return false;
        }
    }

    // Text search filter
    if (!empty($search)) {
        $searchLower = strtolower($search);
        $nameMatch = stripos($store['name'], $searchLower) !== false;
        $addrMatch = stripos($store['address'], $searchLower) !== false;
        $phoneMatch = stripos($store['phone'], $searchLower) !== false;
        if (!$nameMatch && !$addrMatch && !$phoneMatch) {
            return false;
        }
    }

    return true;
});

$result = array_values($filtered);

echo json_encode([
    "status" => "success",
    "timestamp" => time(),
    "total" => count($outlets),
    "count" => count($result),
    "filters" => [
        "division" => $division ?: "all",
        "district" => $district ?: "all",
        "thana" => $thana ?: "all",
        "type" => $type ?: "all",
        "search" => $search ?: null
    ],
    "data" => $result
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
