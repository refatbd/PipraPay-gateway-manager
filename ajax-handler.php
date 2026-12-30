<?php
define('pp_allowed_access', true);
define('pp_skip_model_dispatch', true);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

$pp_root = dirname(__DIR__, 4);
if (!file_exists($pp_root . '/pp-config.php') || !file_exists($pp_root . '/pp-include/pp-controller.php') || !file_exists($pp_root . '/pp-include/pp-model.php')) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Core bootstrap files not found.']);
    exit;
}
require_once $pp_root . '/pp-config.php';
require_once $pp_root . '/pp-include/pp-controller.php';
require_once $pp_root . '/pp-include/pp-model.php';

if (file_exists(__DIR__ . '/functions.php')) {
    require_once __DIR__ . '/functions.php';
}

// --- Admin-only Actions ---
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

if (($global_user_login ?? false) !== true || ($global_auth_via_cookie ?? false) !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

if (function_exists('pp_is_2fa_enabled') && pp_is_2fa_enabled() && function_exists('pp_is_2fa_verified') && !pp_is_2fa_verified()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Two-factor authentication required.']);
    exit;
}

if (function_exists('pp_verify_csrf_request') && !pp_verify_csrf_request()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
    exit;
}

$gm_action = trim((string)($_POST['gm_action'] ?? $_POST['action'] ?? ''));

if ($gm_action === 'save_gateway_order') {
    if (!isset($_POST['order'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'No order data received.']);
        exit;
    }

    $raw_order = (string)$_POST['order'];
    if (strlen($raw_order) > 65536) {
        http_response_code(413);
        echo json_encode(['status' => 'error', 'message' => 'Order payload too large.']);
        exit;
    }

    $order = json_decode($raw_order, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($order)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data received.']);
        exit;
    }

    if (count($order) > 200) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Too many gateway entries.']);
        exit;
    }

    $validated = [];
    $seen_slugs = [];
    foreach ($order as $item) {
        if (!is_array($item) || !isset($item['id'], $item['order']) || !is_numeric($item['order'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid gateway order item.']);
            exit;
        }
        $slug = (string)$item['id'];
        if (!preg_match('/^[a-zA-Z0-9_-]{1,128}$/', $slug) || isset($seen_slugs[$slug])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid or duplicate gateway slug.']);
            exit;
        }
        $display_order = (int)$item['order'];
        if ($display_order < 0 || $display_order > 10000) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Order index out of bounds.']);
            exit;
        }
        $seen_slugs[$slug] = true;
        $validated[] = ['slug' => $slug, 'order' => $display_order];
    }

    global $db_prefix;
    $conn = connectDatabase();
    $tableName = $db_prefix . 'gateway_order';
    $conn->begin_transaction();
    $stmt = $conn->prepare("UPDATE `{$tableName}` SET `display_order` = ? WHERE `plugin_slug` = ?");
    if (!$stmt) {
        $conn->rollback();
        $conn->close();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred while preparing update.']);
        exit;
    }

    $success = true;
    foreach ($validated as $row) {
        $stmt->bind_param('is', $row['order'], $row['slug']);
        if (!$stmt->execute()) {
            $success = false;
            break;
        }
    }
    $stmt->close();

    if ($success) {
        $conn->commit();
        $conn->close();
        echo json_encode(['status' => 'success', 'message' => 'Order saved successfully!']);
    } else {
        $conn->rollback();
        $conn->close();
        http_response_code(500);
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

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Invalid action specified.']);