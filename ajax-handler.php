<?php
// Include the main configuration and controller files to access database functions
if (file_exists(__DIR__ . '/../../../../pp-config.php')) {
    require_once __DIR__ . '/../../../../pp-config.php';
} else {
    die('Config file not found.');
}

if (file_exists(__DIR__ . '/../../../../pp-include/pp-controller.php')) {
    require_once __DIR__ . '/../../../../pp-include/pp-controller.php';
} else {
    die('Controller file not found.');
}

// Load core model to validate pp_admin session cookie against DB ($global_user_login).
if (file_exists(__DIR__ . '/../../../../pp-include/pp-model.php')) {
    require_once __DIR__ . '/../../../../pp-include/pp-model.php';
} else {
    die('Model file not found.');
}

if (file_exists(__DIR__ . '/functions.php')) {
    require_once __DIR__ . '/functions.php';
}


// Set header to output JSON
header('Content-Type: application/json');

// --- Admin-only Actions ---

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

// Security Check: Validate real DB-backed admin session (not just cookie presence).
if (!isset($global_user_login) || $global_user_login !== true) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

// Same-origin CSRF defense.
$expected_host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $header) {
    if (!empty($_SERVER[$header])) {
        $parsed_host = strtolower((string)(parse_url($_SERVER[$header], PHP_URL_HOST) ?? ''));
        if ($expected_host !== '' && $parsed_host !== '' && !hash_equals($expected_host, $parsed_host)) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Cross-origin request rejected.']);
            exit;
        }
        break;
    }
}

$gm_action = (string)($_POST['gm_action'] ?? $_POST['action'] ?? '');

if ($gm_action === 'save_gateway_order') {
    if (!isset($_POST['order'])) {
        echo json_encode(['status' => 'error', 'message' => 'No order data received.']);
        exit;
    }

    $order = json_decode((string)$_POST['order'], true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($order)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data received.']);
        exit;
    }

    global $db_prefix;
    $conn = connectDatabase();
    $tableName = $db_prefix . 'gateway_order';
    $stmt = $conn->prepare("UPDATE `{$tableName}` SET `display_order` = ? WHERE `plugin_slug` = ?");
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred while preparing update.']);
        exit;
    }
    $success = true;

    foreach ($order as $item) {
        if (!is_array($item) || !isset($item['id']) || !isset($item['order']) || !is_numeric($item['order'])) {
            $success = false;
            break;
        }
        $slug = (string)$item['id'];
        if (!preg_match('/^[a-zA-Z0-9_-]{1,128}$/', $slug)) {
            $success = false;
            break;
        }
        $display_order = max(0, (int)$item['order']);
        $stmt->bind_param('is', $display_order, $slug);
        if (!$stmt->execute()) {
            $success = false;
        }
    }
    $stmt->close();
    $conn->close();

    if ($success) {
        echo json_encode(['status' => 'success', 'message' => 'Order saved successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred while saving the order.']);
    }
    exit;
}

if ($gm_action === 'check_for_updates') {
    $update_info = gateway_manager_check_for_github_updates();
    if ($update_info) {
        echo json_encode([
            'status' => true, 
            'update_available' => true, 
            'data' => $update_info
        ]);
    } else {
        echo json_encode([
            'status' => true, 
            'update_available' => false, 
            'message' => 'You are using the latest version of the plugin.'
        ]);
    }
    exit;
}

// Fallback for any other requests
echo json_encode(['status' => 'error', 'message' => 'Invalid action specified.']);