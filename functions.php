<?php
// Hook to run when an admin page is loaded
add_action('pp_admin_initialize', 'gateway_manager_activate');
// Hook to run on the public payment page to inject our scripts and data
add_action('pp_payment_initialize', 'inject_gateway_order_data');

/**
 * Creates the database table and populates it with gateways if it doesn't exist.
 */
function gateway_manager_activate()
{
    global $db_prefix;
    $conn = connectDatabase();
    $tableName = $db_prefix . 'gateway_order';

    // Create the custom table to store the order
    $sql = "CREATE TABLE IF NOT EXISTS `$tableName` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `plugin_slug` VARCHAR(255) NOT NULL UNIQUE,
        `display_order` INT NOT NULL DEFAULT 0
    )";
    $conn->query($sql);
    
    // Populate the table with any gateways that are not already in it
    $all_gateways = json_decode(getData($db_prefix.'plugins', 'WHERE plugin_dir="payment-gateway"'), true);
    if (!empty($all_gateways['status'])) {
        $stmt_check = $conn->prepare("SELECT 1 FROM `{$tableName}` WHERE `plugin_slug` = ? LIMIT 1");
        $stmt_ins = $conn->prepare("INSERT INTO `{$tableName}` (`plugin_slug`, `display_order`) VALUES (?, 0)");
        if ($stmt_check && $stmt_ins) {
            foreach ($all_gateways['response'] as $gateway) {
                $slug = (string)($gateway['plugin_slug'] ?? '');
                if ($slug === '' || !preg_match('/^[a-zA-Z0-9_-]{1,128}$/', $slug)) {
                    continue;
                }
                $stmt_check->bind_param('s', $slug);
                $stmt_check->execute();
                $result = $stmt_check->get_result();
                if ($result && $result->num_rows === 0) {
                    $stmt_ins->bind_param('s', $slug);
                    $stmt_ins->execute();
                }
            }
            $stmt_check->close();
            $stmt_ins->close();
        }
    }

    $conn->close();
}

/**
 * Injects the gateway order as a JavaScript variable and enqueues the frontend script.
 */
function inject_gateway_order_data()
{
    global $db_prefix;
    $conn = connectDatabase();
    $order_table = $db_prefix . 'gateway_order';

    // Fetch the ordered list of gateway slugs
    $sql = "SELECT `plugin_slug` FROM `$order_table` ORDER BY `display_order` ASC";
    $result = $conn->query($sql);

    $ordered_slugs = [];
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $ordered_slugs[] = $row['plugin_slug'];
        }
    }
    $conn->close();

    // Embed the ordered slugs safely into a JavaScript variable
    echo '<script>';
    echo 'window.gatewayOrder = ' . json_encode($ordered_slugs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';';
    echo '</script>';

    // Enqueue the frontend JavaScript file using validated site URL
    $site_url = function_exists('pp_get_site_url') ? pp_get_site_url() : '';
    $script_url = htmlspecialchars($site_url . '/pp-content/plugins/modules/gateway-manager/assets/frontend.js', ENT_QUOTES, 'UTF-8');
    echo '<script src="' . $script_url . '"></script>';
}

// --- Update Checker ---

function gateway_manager_check_for_github_updates() {
    $current_version = '1.3.1'; 
    $github_repo = 'refatbd/PipraPay-gateway-manager';

    $api_url = "https://api.github.com/repos/{$github_repo}/releases/latest";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'PipraPay Plugin Update Checker'
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    if ($response) {
        $release_data = json_decode($response, true);

        if (isset($release_data['tag_name'])) {
            $latest_version = ltrim($release_data['tag_name'], 'v');

            if (version_compare($latest_version, $current_version, '>')) {
                $download_url = '';
                $allowed_hosts = ['github.com', 'api.github.com', 'codeload.github.com', 'objects.githubusercontent.com'];
                if (!empty($release_data['assets'])) {
                    foreach ($release_data['assets'] as $asset) {
                        if (strpos($asset['name'], '.zip') !== false) {
                            $candidate = (string)($asset['browser_download_url'] ?? '');
                            $parts = parse_url($candidate);
                            if (is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https' && in_array(strtolower($parts['host'] ?? ''), $allowed_hosts, true)) {
                                $download_url = $candidate;
                            }
                            break;
                        }
                    }
                }
                
                return [
                    'new_version' => (string)$latest_version,
                    'download_url' => $download_url,
                    'changelog' => htmlspecialchars((string)($release_data['body'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                ];
            }
        }
    }

    return null;
}