<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
requireAuth('moderator');

$db = getDB();

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$name = trim($_POST['name'] ?? '');
$package = trim($_POST['package_name'] ?? '');
$developer = trim($_POST['developer'] ?? '');
$category = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');
$size = trim($_POST['size'] ?? '');
$version = trim($_POST['version'] ?? '');
$icon = trim($_POST['icon_url'] ?? '');
$apk = trim($_POST['apk_url'] ?? '');
$screenshots = trim($_POST['screenshots'] ?? '');
$downloads = intval($_POST['downloads'] ?? 0);
$rating = floatval($_POST['rating'] ?? 0);
$is_featured = isset($_POST['is_featured']) ? intval($_POST['is_featured']) : 0;
$is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;
$tech_data = $_POST['tech_data'] ?? '';

// Essential fields only
$min_android = trim($_POST['min_android'] ?? '5.0');
$target_android = trim($_POST['target_android'] ?? 'Latest');
$sha256 = trim($_POST['sha256'] ?? '');
$sha1 = trim($_POST['sha1'] ?? '');
$md5 = trim($_POST['md5'] ?? '');
$cpu_architecture = trim($_POST['cpu_architecture'] ?? 'ARM, ARM64, x86');
$min_sdk = isset($_POST['min_sdk']) ? intval($_POST['min_sdk']) : 21;
$target_sdk = isset($_POST['target_sdk']) ? intval($_POST['target_sdk']) : 34;
$whats_new = trim($_POST['whats_new'] ?? '');
$mod_info = trim($_POST['mod_info'] ?? '');

if ($name === '' || $package === '' || $apk === '' || $icon === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    if ($id > 0) {
        $stmt = $db->prepare('UPDATE apps SET 
            name=?, package_name=?, developer=?, category=?, description=?, size=?, version=?, 
            icon_url=?, apk_url=?, screenshots=?, downloads=?, rating=?, is_featured=?, is_active=?, tech_data=?,
            min_android=?, target_android=?, sha256=?, sha1=?, md5=?, cpu_architecture=?, min_sdk=?, target_sdk=?,
            whats_new=?, mod_info=?,
            updated_at=CURRENT_TIMESTAMP 
            WHERE id=?');
        $stmt->execute([
            $name, $package, $developer, $category, $description, $size, $version,
            $icon, $apk, $screenshots, $downloads, $rating, $is_featured, $is_active, $tech_data,
            $min_android, $target_android, $sha256, $sha1, $md5, $cpu_architecture, $min_sdk, $target_sdk,
            $whats_new, $mod_info,
            $id
        ]);
    } else {
        $stmt = $db->prepare('INSERT INTO apps (
            name, package_name, developer, category, description, size, version, 
            icon_url, apk_url, screenshots, downloads, rating, is_featured, is_active, tech_data,
            min_android, target_android, sha256, sha1, md5, cpu_architecture, min_sdk, target_sdk,
            whats_new, mod_info
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $name, $package, $developer, $category, $description, $size, $version,
            $icon, $apk, $screenshots, $downloads, $rating, $is_featured, $is_active, $tech_data,
            $min_android, $target_android, $sha256, $sha1, $md5, $cpu_architecture, $min_sdk, $target_sdk,
            $whats_new, $mod_info
        ]);
        $id = $db->lastInsertId();
    }
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
