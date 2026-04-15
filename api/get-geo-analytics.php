<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

requireAuth('moderator');

try {
    $db = getDB();
    
    // Get unique visitors (count unique IPs)
    $stmt = $db->query("SELECT COUNT(DISTINCT ip_address) as unique_visitors FROM analytics WHERE ip_address != ''");
    $uniqueVisitors = $stmt->fetch(PDO::FETCH_ASSOC)['unique_visitors'];
    
    // Get total visits
    $stmt = $db->query("SELECT COUNT(*) as total_visits FROM analytics");
    $totalVisits = $stmt->fetch(PDO::FETCH_ASSOC)['total_visits'];
    
    // Get visitors by country with percentage
    $stmt = $db->query("
        SELECT 
            country, 
            COUNT(*) as visits,
            COUNT(DISTINCT ip_address) as unique_users
        FROM analytics 
        WHERE country IS NOT NULL AND country != ''
        GROUP BY country 
        ORDER BY visits DESC 
        LIMIT 15
    ");
    $byCountry = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get visitors by region
    $stmt = $db->query("
        SELECT 
            region,
            country,
            COUNT(*) as visits,
            COUNT(DISTINCT ip_address) as unique_users
        FROM analytics 
        WHERE region IS NOT NULL AND region != ''
        GROUP BY region, country 
        ORDER BY visits DESC 
        LIMIT 15
    ");
    $byRegion = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get visitors by city (if available)
    $stmt = $db->query("
        SELECT 
            region as city,
            country,
            COUNT(*) as visits,
            COUNT(DISTINCT ip_address) as unique_users
        FROM analytics 
        WHERE region IS NOT NULL AND region != ''
        GROUP BY region, country 
        ORDER BY visits DESC 
        LIMIT 10
    ");
    $byCity = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent unique visitors with their geo data
    $stmt = $db->query("
        SELECT 
            ip_address,
            country,
            region,
            user_agent,
            MIN(created_at) as first_visit,
            MAX(created_at) as last_visit,
            COUNT(*) as visit_count
        FROM analytics 
        WHERE ip_address IS NOT NULL AND ip_address != ''
        GROUP BY ip_address
        ORDER BY last_visit DESC 
        LIMIT 20
    ");
    $recentVisitors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get visits over last 30 days
    $stmt = $db->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as visits,
            COUNT(DISTINCT ip_address) as unique_visitors
        FROM analytics 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");
    $last30Days = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get new visitors today
    $stmt = $db->query("
        SELECT COUNT(DISTINCT ip_address) as new_today
        FROM analytics 
        WHERE DATE(created_at) = CURDATE()
    ");
    $newToday = $stmt->fetch(PDO::FETCH_ASSOC)['new_today'];
    
    // Get device statistics
    $stmt = $db->query("
        SELECT 
            COALESCE(device, 'Unknown') as device,
            COUNT(*) as count
        FROM analytics 
        WHERE device IS NOT NULL
        GROUP BY device
        ORDER BY count DESC
    ");
    $byDevice = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get browser statistics
    $stmt = $db->query("
        SELECT 
            COALESCE(browser, 'Unknown') as browser,
            COUNT(*) as count
        FROM analytics 
        WHERE browser IS NOT NULL
        GROUP BY browser
        ORDER BY count DESC
        LIMIT 10
    ");
    $byBrowser = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'uniqueVisitors' => (int)$uniqueVisitors,
        'totalVisits' => (int)$totalVisits,
        'newToday' => (int)$newToday,
        'byCountry' => $byCountry,
        'byRegion' => $byRegion,
        'byCity' => $byCity,
        'byDevice' => $byDevice,
        'byBrowser' => $byBrowser,
        'recentVisitors' => $recentVisitors,
        'last30Days' => $last30Days
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
