<?php
$servername = "sql302.infinityfree.com";
$username   = "if0_42556680";
$password   = "1425Jojo82";
$dbname     = "if0_42556680_joud";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ===== معالجة الإدراج (يدعم GET) =====
$message = "";
if (isset($_GET['submit'])) {
    $name = trim($_GET['name']);
    $age  = (int)$_GET['age'];
    if (!empty($name) && $age > 0) {
        $stmt = $conn->prepare("INSERT INTO user (name, age) VALUES (?, ?)");
        $stmt->bind_param("si", $name, $age);
        if ($stmt->execute()) {
            $message = "✅ New record created successfully!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "⚠️ Please enter valid name and age.";
    }
}

// ===== جلب جميع البيانات لعرضها =====
$result = $conn->query("SELECT * FROM user ORDER BY id DESC");
$users  = $result->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة المستخدمين</title>
    <style>
        body { font-family: Arial; background: #f4f7fa; padding: 20px; display: flex; justify-content: center; }
        .container { max-width: 800px; width: 100%; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .msg { padding: 10px; border-radius: 5px; margin: 15px 0; }
        .success { background: #d4edda; color: #155724; }
        .error   { background: #f8d7da; color: #721c24; }
        .form-row { display: flex; flex-wrap: wrap; gap: 10px; margin: 20px 0; }
        .form-row input { flex: 1 1 150px; padding: 10px; border: 1px solid #ccc; border-radius: 6px; }
        .form-row button { padding: 10px 25px; background: #3498db; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: center; border-bottom: 1px solid #ddd; }
        th { background: #2c3e50; color: #fff; }
        .status-badge { display: inline-block; padding: 4px 16px; border-radius: 20px; font-weight: bold; }
        .status-0 { background: #e74c3c; color: #fff; }
        .status-1 { background: #2ecc71; color: #fff; }
        .toggle-btn { background: #f39c12; border: none; color: #fff; padding: 5px 15px; border-radius: 20px; cursor: pointer; }
        .toggle-btn.loading { opacity: 0.6; pointer-events: none; }
        #ajax-msg { margin-top: 15px; padding: 10px; border-radius: 6px; display: none; }
        .ajax-success { background: #d4edda; color: #155724; display: block; }
        .ajax-error   { background: #f8d7da; color: #721c24; display: block; }
    </style>
</head>
<body>
<div class="container">

    <h2>📋 إدارة المستخدمين</h2>

    <?php if (!empty($message)): ?>
        <div class="msg <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <!-- نموذج الإدخال -->
    <form method="get" action="" class="form-row">
        <input type="text" name="name" placeholder="الاسم" required>
        <input type="number" name="age" placeholder="العمر" required min="1">
        <button type="submit" name="submit">إرسال</button>
    </form>

    <!-- جدول عرض البيانات -->
    <table id="users-table">
        <thead>
            <tr><th>#</th><th>الاسم</th><th>العمر</th><th>الحالة</th><th>الإجراء</th></tr>
        </thead>
        <tbody id="users-body">
            <?php if (count($users) > 0): ?>
                <?php foreach ($users as $user): ?>
                    <tr id="row-<?= $user['id'] ?>">
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['name']) ?></td>
                        <td><?= $user['age'] ?></td>
                        <td>
                            <span class="status-badge status-<?= $user['status'] ?? 0 ?>">
                                <?= ($user['status'] ?? 0) ? 'نشط' : 'غير نشط' ?>
                            </span>
                        </td>
                        <td>
                            <button class="toggle-btn" 
                                    data-id="<?= $user['id'] ?>" 
                                    data-status="<?= $user['status'] ?? 0 ?>">
                                تبديل
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">لا توجد بيانات</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div id="ajax-msg"></div>
</div>

<script>
document.querySelectorAll('.toggle-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.dataset.id;
        const status = parseInt(this.dataset.status);
        const newStatus = status === 0 ? 1 : 0;

        this.classList.add('loading');
        this.textContent = '...';

        fetch('toggle.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}&status=${newStatus}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.getElementById('row-' + id);
                const span = row.querySelector('.status-badge');
                span.className = 'status-badge status-' + newStatus;
                span.textContent = newStatus ? 'نشط' : 'غير نشط';
                this.dataset.status = newStatus;
                showMsg('✅ تم تحديث الحالة', 'ajax-success');
            } else {
                showMsg('❌ فشل: ' + data.error, 'ajax-error');
            }
        })
        .catch(() => showMsg('⚠️ خطأ في الاتصال', 'ajax-error'))
        .finally(() => {
            this.classList.remove('loading');
            this.textContent = 'تبديل';
        });
    });
});

function showMsg(text, cls) {
    const el = document.getElementById('ajax-msg');
    el.textContent = text;
    el.className = cls;
    el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 4000);
}
</script>
</body>
</html>
