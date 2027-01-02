<?php
// all parcel reading and saving goes through MySQL here.
require_once __DIR__ . '/../config/db.php';   // gives $conn
date_default_timezone_set('Asia/Kuala_Lumpur');

const SIZES = ['S' => 'Small', 'M' => 'Medium', 'L' => 'Large'];

function run_sql(mysqli $conn, string $sql, array $params = []): mysqli_stmt {
    $stmt = $conn->prepare($sql);
    if (!$stmt) die('Database error: ' . $conn->error);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    if (!$stmt->execute()) die('Database error: ' . $stmt->error);
    return $stmt;
}

// Returns parcels in the same shape the pages already use
function load_parcels(mysqli $conn): array {
    $rows = run_sql($conn, 'SELECT p.*, l.rack_no, l.layer FROM parcel p
        LEFT JOIN storage_location l ON l.location_id = p.location_id')->get_result();
    $list = [];
    while ($r = $rows->fetch_assoc()) {
        $colour = (string) $r['colour'];
        $list[] = [
            'id'             => (int) $r['parcel_no'],
            'package_no'     => 'P' . str_pad($r['parcel_no'], 4, '0', STR_PAD_LEFT),
            'tracking_no'    => $r['tracking_no'],
            'recipient_name' => (string) $r['recipient_name'],
            'collector_id'   => (string) $r['collector_id'],
            'arrival_date'   => $r['arrival_date'],
            'shelf_no'       => (string) $r['rack_no'],
            'layer_no'       => $r['layer'] ? chr(64 + (int) $r['layer']) : '',
            'size'           => array_search($r['size'], SIZES) ?: 'M',
            'color'          => $colour,
            'swatch'         => preg_match('/^#[0-9a-f]{6}$/i', $colour) ? $colour : '',
            'status'         => $r['status'] === 'Collected' ? 'COLLECTED' : 'NOT COLLECTED',
            'collected_at'   => (string) $r['collected_at'],
        ];
    }
    return $list;
}

// Finds the storage location (rack + layer A-E), or creates it
function location_id(mysqli $conn, string $rack, string $layer): int {
    $number = ord(strtoupper($layer ?: 'A')) - 64;
    $row = run_sql($conn, 'SELECT location_id FROM storage_location WHERE rack_no = ? AND layer = ?',
        [$rack, $number])->get_result()->fetch_assoc();
    if ($row) return (int) $row['location_id'];
    run_sql($conn, 'INSERT INTO storage_location (rack_no, layer) VALUES (?, ?)', [$rack, $number]);
    return $conn->insert_id;
}

// Saves a new parcel and returns its parcel number
function add_parcel(mysqli $conn, array $p): int {
    $user = null;   // not linked to an account at registration
    run_sql($conn, "INSERT INTO parcel (tracking_no, size, colour, arrival_date, status,
        location_id, user_id, recipient_name) VALUES (?, ?, ?, ?, 'Collect Now', ?, ?, ?)", [
        $p['tracking_no'], SIZES[$p['size']] ?? 'Medium', $p['color'], $p['arrival_date'],
        location_id($conn, $p['shelf_no'], $p['layer_no']), $user['user_id'] ?? null,
        $p['recipient_name'],
    ]);
    $id = $conn->insert_id;
    sync_json($conn);
    return $id;
}

// Saves the changes made on the details page
function update_parcel(mysqli $conn, array $p): void {
    $collected = $p['status'] === 'COLLECTED';
    run_sql($conn, 'UPDATE parcel SET tracking_no = ?, size = ?, colour = ?, arrival_date = ?,
        status = ?, location_id = ?, recipient_name = ?, collector_id = ?,
        collected_at = IF(? = 1, COALESCE(collected_at, ?), NULL) WHERE parcel_no = ?', [
        $p['tracking_no'], SIZES[$p['size']] ?? 'Medium', $p['color'], $p['arrival_date'],
        $collected ? 'Collected' : 'Collect Now',
        location_id($conn, $p['shelf_no'], $p['layer_no']), $p['recipient_name'],
        $p['collector_id'], $collected ? 1 : 0, date('Y-m-d H:i:s'), $p['id'],
    ]);
    
    if ($collected) {
        run_sql($conn, 'INSERT INTO collection (parcel_no, user_id, collection_date)
            SELECT parcel_no,
                (SELECT user_id FROM user WHERE matric_staff_id = parcel.collector_id),
                collected_at
            FROM parcel WHERE parcel_no = ?
            ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)', [$p['id']]);
    } else {
        run_sql($conn, 'DELETE FROM collection WHERE parcel_no = ?', [$p['id']]);
    }

    sync_json($conn);
}

// Writes a copy of all parcels to storage/parcels.json
function sync_json(mysqli $conn): void {
    $dir = __DIR__ . '/../../storage';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($dir . '/parcels.json',
        json_encode(load_parcels($conn), JSON_PRETTY_PRINT), LOCK_EX);
}