<?php
header('Content-Type: application/json');

// إعدادات الاتصال (نفس البيانات)
$host = 'sql302.infinityfree.com';
$dbname = 'if0_42556680_joud';
$username = 'if0_42556680';
$password = '1425Jojo82';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_POST['id']) && isset($_POST['status'])) {
        $id = (int)$_POST['id'];
        $status = (int)$_POST['status'];
        $stmt = $pdo->prepare("UPDATE user SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'لم يتم التحديث']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'بيانات ناقصة']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}