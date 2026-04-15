<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
require_once __DIR__ . '/../config.php';

$db = getDB();

// ============================================
// DEVICE & BROWSER DETECTION
// ============================================
function detectDevice($userAgent) {
    $mobile_agents = ['iPhone', 'iPad', 'Android', 'webOS', 'BlackBerry', 'Windows Phone', 'Mobile'];
    $tablet_agents = ['iPad', 'Android.*Tablet', 'Tablet'];
    
    foreach ($tablet_agents as $agent) {
        if (preg_match("/$agent/i", $userAgent)) {
            return 'Tablet';
        }
    }
    
    foreach ($mobile_agents as $agent) {
        if (preg_match("/$agent/i", $userAgent)) {
            return 'Mobile';
        }
    }
    
    return 'Desktop';
}

function detectBrowser($userAgent) {
    $browsers = [
        'Edge' => 'Edg',
        'Chrome' => 'Chrome',
        'Safari' => 'Safari',
        'Firefox' => 'Firefox',
        'Opera' => 'OPR|Opera',
        'IE' => 'MSIE|Trident'
    ];
    
    foreach ($browsers as $name => $pattern) {
        if (preg_match("/$pattern/i", $userAgent)) {
            // Get version if possible
            if (preg_match("/$pattern" . '[\\/\s]?([\d.]+)' . "/i", $userAgent, $matches)) {
                return $name . ' ' . $matches[1];
            }
            return $name;
        }
    }
    
    return 'Unknown';
}

function detectOS($userAgent) {
    $os_array = [
        'Windows 11' => 'Windows NT 10.0.*Win64',
        'Windows 10' => 'Windows NT 10.0',
        'Windows 8.1' => 'Windows NT 6.3',
        'Windows 8' => 'Windows NT 6.2',
        'Windows 7' => 'Windows NT 6.1',
        'Mac OS X' => 'Mac OS X',
        'Android' => 'Android',
        'Linux' => 'Linux',
        'iOS' => 'iPhone|iPad|iPod',
        'Ubuntu' => 'Ubuntu'
    ];
    
    foreach ($os_array as $os => $pattern) {
        if (preg_match("/$pattern/i", $userAgent)) {
            return $os;
        }
    }
    
    return 'Unknown';
}

// ============================================
// IP DETECTION (Multiple Methods)
// ============================================
function getClientIP() {
    $ip = '';
    
    // Try various headers (for proxy/load balancer support)
    $headers = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'HTTP_X_REAL_IP',
        'REMOTE_ADDR'
    ];
    
    foreach ($headers as $header) {
        if (isset($_SERVER[$header])) {
            $ip = $_SERVER[$header];
            
            // Handle comma-separated IPs (X-Forwarded-For)
            if (strpos($ip, ',') !== false) {
                $ips = explode(',', $ip);
                $ip = trim($ips[0]);
            }
            
            // Validate IP
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $ip ?: 'unknown';
}

// ============================================
// GEOLOCATION DETECTION (Multiple APIs)
// ============================================
function getGeolocation($ip) {
    // Check if local/private IP
    $isLocal = (
        $ip === '127.0.0.1' || 
        $ip === '::1' || 
        $ip === 'unknown' ||
        strpos($ip, '192.168.') === 0 || 
        strpos($ip, '10.') === 0 || 
        preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip)
    );
    
    if ($isLocal) {
        // Get external IP for testing
        $externalIP = @file_get_contents('https://api.ipify.org?format=text');
        if ($externalIP && filter_var($externalIP, FILTER_VALIDATE_IP)) {
            $ip = $externalIP;
        } else {
            return [
                'country' => 'Unknown',
                'region' => 'Unknown',
                'city' => 'Unknown',
                'countryCode' => '',
                'detected' => false,
                'ip' => $ip
            ];
        }
    }
    
    // Multiple professional geolocation APIs (in priority order)
    $apis = [
        // API 1: ip-api.com (Free, 45 requests/minute, very accurate)
        function($ip) {
            $url = "http://ip-api.com/json/{$ip}?fields=status,message,country,countryCode,region,regionName,city,lat,lon,timezone,isp";
            $response = @file_get_contents($url, false, stream_context_create([
                'http' => ['timeout' => 5, 'user_agent' => 'Mozilla/5.0']
            ]));
            
            if ($response) {
                $data = json_decode($response, true);
                if ($data && $data['status'] === 'success') {
                    return [
                        'country' => $data['country'] ?? 'Unknown',
                        'region' => $data['regionName'] ?? 'Unknown',
                        'city' => $data['city'] ?? 'Unknown',
                        'countryCode' => $data['countryCode'] ?? '',
                        'detected' => true
                    ];
                }
            }
            return null;
        },
        
        // API 2: ipapi.co (Free, 1000 requests/day)
        function($ip) {
            $url = "https://ipapi.co/{$ip}/json/";
            $response = @file_get_contents($url, false, stream_context_create([
                'http' => ['timeout' => 5, 'user_agent' => 'Mozilla/5.0'],
                'ssl' => ['verify_peer' => false]
            ]));
            
            if ($response) {
                $data = json_decode($response, true);
                if ($data && !isset($data['error']) && isset($data['country_name'])) {
                    return [
                        'country' => $data['country_name'] ?? 'Unknown',
                        'region' => $data['region'] ?? 'Unknown',
                        'city' => $data['city'] ?? 'Unknown',
                        'countryCode' => $data['country_code'] ?? '',
                        'detected' => true
                    ];
                }
            }
            return null;
        },
        
        // API 3: ipwhois.app (Free, unlimited)
        function($ip) {
            $url = "http://ipwhois.app/json/{$ip}";
            $response = @file_get_contents($url, false, stream_context_create([
                'http' => ['timeout' => 5, 'user_agent' => 'Mozilla/5.0']
            ]));
            
            if ($response) {
                $data = json_decode($response, true);
                if ($data && $data['success'] === true) {
                    return [
                        'country' => $data['country'] ?? 'Unknown',
                        'region' => $data['region'] ?? 'Unknown',
                        'city' => $data['city'] ?? 'Unknown',
                        'countryCode' => $data['country_code'] ?? '',
                        'detected' => true
                    ];
                }
            }
            return null;
        }
    ];
    
    // Try each API until successful
    foreach ($apis as $api) {
        try {
            $result = $api($ip);
            if ($result && $result['country'] !== 'Unknown') {
                $result['ip'] = $ip;
                return $result;
            }
        } catch (Exception $e) {
            continue;
        }
    }
    
    // Fallback if all APIs fail
    return [
        'country' => 'Unknown',
        'region' => 'Unknown',
        'city' => 'Unknown',
        'countryCode' => '',
        'detected' => false,
        'ip' => $ip
    ];
}

// ============================================
// MAIN TRACKING LOGIC
// ============================================

$ip = getClientIP();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
$page = $_GET['page'] ?? $_SERVER['REQUEST_URI'] ?? '/';
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// Detect device and browser
$device = detectDevice($userAgent);
$browser = detectBrowser($userAgent);

// Get geolocation
$geo = getGeolocation($ip);

try {
    // Insert tracking data (MySQL version)
    if (DB_TYPE === 'mysql') {
        // MySQL - insert with all columns
        $stmt = $db->prepare('INSERT INTO analytics (ip_address, user_agent, page, referrer, country, region, city, device, browser, os, language) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $os = detectOS($userAgent);
        $language = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'en', 0, 2);
        $stmt->execute([$ip, $userAgent, $page, $referer, $geo['country'], $geo['region'], $geo['city'] ?? 'Unknown', $device, $browser, $os, $language]);
    } else {
        // SQLite - check columns dynamically
        $tableCheck = $db->query("PRAGMA table_info(analytics)");
        $columns = $tableCheck->fetchAll(PDO::FETCH_ASSOC);
        $hasDeviceColumn = false;
        
        foreach ($columns as $column) {
            if ($column['name'] === 'device') {
                $hasDeviceColumn = true;
                break;
            }
        }
        
        if ($hasDeviceColumn) {
            $stmt = $db->prepare('INSERT INTO analytics (ip_address, user_agent, page, referrer, country, region, device, browser) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$ip, $userAgent, $page, $referer, $geo['country'], $geo['region'], $device, $browser]);
        } else {
            $stmt = $db->prepare('INSERT INTO analytics (ip_address, user_agent, page, referrer, country, region) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$ip, $userAgent, $page, $referer, $geo['country'], $geo['region']]);
        }
    }
    
    echo json_encode([
        'success' => true,
        'ip' => $ip,
        'country' => $geo['country'],
        'region' => $geo['region'],
        'city' => $geo['city'],
        'countryCode' => $geo['countryCode'],
        'device' => $device,
        'browser' => $browser,
        'detected' => $geo['detected']
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
