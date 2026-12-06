<?php
require_once __DIR__ . '/../connect.php';
require_once 'check_permission.php';

checkRole(['admin', 'letan']);
$message = '';

// 1. Xử lý lưu form POST (Thêm mới hoặc Cập nhật người dùng)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action  = $_POST['action'];
    $hoten   = trim($_POST['hoten'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $sdt     = trim($_POST['sdt'] ?? '');
    $diachi  = trim($_POST['diachi'] ?? '');

    if ($action === 'them_nguoi_dung') {
        $matkhau = $_POST['matkhau'] ?? '';

        if ($hoten === '' || $email === '' || $matkhau === '') {
            $message = '<script>alert("Vui lòng nhập đầy đủ họ tên, email và mật khẩu.");</script>';
        } else {
            $check = $conn->prepare("SELECT id FROM taikhoan WHERE email = ? OR hoten = ? LIMIT 1");
            $check->bind_param("ss", $email, $hoten);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();

            if ($exists) {
                $message = '<script>alert("Email hoặc tên người dùng đã tồn tại!");</script>';
            } else {
                $hash   = password_hash($matkhau, PASSWORD_DEFAULT);
                $role   = 'khachhang';
                $status = 'hoatdong';

                $stmt = $conn->prepare("INSERT INTO taikhoan(hoten, matkhau, sdt, diachi, email, ngaytao, trangthai, vaitro) VALUES(?, ?, ?, ?, ?, NOW(), ?, ?)");
                $stmt->bind_param("sssssss", $hoten, $hash, $sdt, $diachi, $email, $status, $role);

                if ($stmt->execute()) {
                    echo "<script>alert('Thêm người dùng mới thành công!'); window.location.href='admin.php?page=userManagement';</script>";
                    exit;
                } else {
                    $message = '<script>alert("Lỗi SQL: ' . addslashes($stmt->error) . '");</script>';
                }
            }
        }
    } elseif ($action === 'sua_nguoi_dung') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0 || $hoten === '' || $email === '') {
            $message = '<script>alert("Vui lòng nhập đầy đủ họ tên và email.");</script>';
        } else {
            // Kiểm tra trùng email hoặc họ tên với tài khoản khác
            $check = $conn->prepare("SELECT id FROM taikhoan WHERE (email = ? OR hoten = ?) AND id != ? LIMIT 1");
            $check->bind_param("ssi", $email, $hoten, $id);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();

            if ($exists) {
                $message = '<script>alert("Email hoặc tên người dùng đã được sử dụng bởi tài khoản khác!");</script>';
            } else {
                // Chỉ cập nhật thông tin cơ bản, không đụng đến mật khẩu
                $stmt = $conn->prepare("UPDATE taikhoan SET hoten = ?, email = ?, sdt = ?, diachi = ? WHERE id = ? AND vaitro = 'khachhang'");
                $stmt->bind_param("ssssi", $hoten, $email, $sdt, $diachi, $id);

                if ($stmt->execute()) {
                    echo "<script>alert('Cập nhật thông tin khách hàng thành công!'); window.location.href='admin.php?page=userManagement';</script>";
                    exit;
                } else {
                    $message = '<script>alert("Lỗi SQL: ' . addslashes($stmt->error) . '");</script>';
                }
            }
        }
    }
}

// Lấy thông tin khách hàng nếu đang bấm nút "Sửa"
$editUser = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    if ($edit_id > 0) {
        $stmt_edit = $conn->prepare("SELECT id, hoten, email, sdt, diachi FROM taikhoan WHERE id = ? AND vaitro = 'khachhang' LIMIT 1");
        $stmt_edit->bind_param("i", $edit_id);
        $stmt_edit->execute();
        $editUser = $stmt_edit->get_result()->fetch_assoc();
    }
}

// 2. Thống kê tổng số khách hàng, hoạt động và bị khóa
$countResult = $conn->query("
    SELECT
      COUNT(*) total,
      SUM(trangthai='hoatdong') active,
      SUM(trangthai='khoa') blocked
    FROM taikhoan
    WHERE vaitro = 'khachhang'
");
$stats = $countResult->fetch_assoc();

// 3. Xử lý tìm kiếm + phân trang
$limit = 10;
$page = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
if ($page < 1) {
    $page = 1;
}
$start = ($page - 1) * $limit;

$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$where_clauses = ["vaitro = 'khachhang'"];
$params = [];
$types = "";

if ($keyword !== '') {
    $where_clauses[] = "(hoten LIKE ? OR email LIKE ? OR sdt LIKE ?)";
    $search_term = "%$keyword%";
    $params = [$search_term, $search_term, $search_term];
    $types = "sss";
}

$sql_where = " WHERE " . implode(" AND ", $where_clauses);

// Đếm tổng số bản ghi để chia trang
$sql_count = "SELECT COUNT(*) AS total FROM taikhoan" . $sql_where;
if (!empty($params)) {
    $stmt_count = $conn->prepare($sql_count);
    $stmt_count->bind_param($types, ...$params);
    $stmt_count->execute();
    $total_records = (int)$stmt_count->get_result()->fetch_assoc()['total'];
} else {
    $total_records = (int)$conn->query($sql_count)->fetch_assoc()['total'];
}

$total_pages = max(1, (int)ceil($total_records / $limit));

// Truy vấn danh sách khách hàng theo trang
$sql = "SELECT * FROM taikhoan" . $sql_where . " ORDER BY id DESC LIMIT ?, ?";
$params_page = $params;
$params_page[] = $start;
$params_page[] = $limit;
$types_page = $types . "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types_page, ...$params_page);
$stmt->execute();
$result = $stmt->get_result();
?>

<?php echo $message; ?>

<div class="hh-page">
    <div class="hh-page-heading">
        <div>
            <span class="hh-eyebrow">HARMONY HOTEL / ADMIN</span>
            <h1>Quản lý người dùng</h1>
            <p>Theo dõi tình trạng và thông tin từng người dùng trong khách sạn.</p>
        </div>
    </div>

    <div class="hh-stat-grid">
        <div class="hh-stat-card"><span>Tổng số khách hàng</span><strong><?= (int)$stats['total'] ?></strong><small>Toàn hệ thống</small></div>
        <div class="hh-stat-card"><span>Khách hàng hoạt động</span><strong><?= (int)$stats['active'] ?></strong><small>Đang hoạt động</small></div>
        <div class="hh-stat-card"><span>Khách hàng bị khóa</span><strong><?= (int)$stats['blocked'] ?></strong><small>Đang bị khóa</small></div>
    </div>

    <!-- Form Thêm / Cập nhật thông tin người dùng -->
    <section class="hh-card" id="userForm">
        <div class="hh-card-heading">
            <div>
                <span class="hh-eyebrow">USER INFORMATION</span>
                <h2><?= $editUser ? 'Cập nhật thông tin khách hàng' : 'Thêm người dùng mới' ?></h2>
            </div>
        </div>

        <form method="post" class="hh-form">
            <input type="hidden" name="action" value="<?= $editUser ? 'sua_nguoi_dung' : 'them_nguoi_dung' ?>">
            <?php if ($editUser): ?>
                <input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
            <?php endif; ?>

            <div class="hh-form-grid">
                <div class="hh-field">
                    <label>Họ và tên</label>
                    <input type="text" name="hoten" required value="<?= htmlspecialchars($editUser['hoten'] ?? ($_POST['hoten'] ?? '')) ?>">
                </div>
                <div class="hh-field">
                    <label>Email</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($editUser['email'] ?? ($_POST['email'] ?? '')) ?>">
                </div>

                <!-- Chỉ hiển thị ô mật khẩu khi Thêm mới -->
                <?php if (!$editUser): ?>
                    <div class="hh-field">
                        <label>Mật khẩu</label>
                        <input type="password" name="matkhau" required>
                    </div>
                <?php endif; ?>

                <div class="hh-field">
                    <label>Số điện thoại</label>
                    <input type="text" name="sdt" value="<?= htmlspecialchars($editUser['sdt'] ?? ($_POST['sdt'] ?? '')) ?>">
                </div>
                <div class="hh-field hh-field-full">
                    <label>Địa chỉ</label>
                    <input type="text" name="diachi" value="<?= htmlspecialchars($editUser['diachi'] ?? ($_POST['diachi'] ?? '')) ?>">
                </div>
            </div>

            <div class="hh-form-actions">
                <button class="hh-btn hh-btn-primary" type="submit"><?= $editUser ? 'Lưu cập nhật' : 'Thêm người dùng' ?></button>
                <?php if ($editUser): ?>
                    <a class="hh-btn hh-btn-light" href="admin.php?page=userManagement">Hủy chỉnh sửa</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- Danh sách khách hàng -->
    <section class="hh-card">
        <div class="hh-card-heading">
            <div>
                <h2>Danh sách khách hàng</h2>
            </div>
        </div>
        <form method="GET" action="admin.php" class="hh-filter-bar">
            <?php if (isset($_GET['page'])): ?>
                <input type="hidden" name="page" value="<?= htmlspecialchars($_GET['page']) ?>">
            <?php endif; ?>

            <input type="text"
                name="q"
                placeholder="Nhập tên, email hoặc số điện thoại..."
                value="<?= htmlspecialchars($keyword) ?>">

            <button type="submit" class="hh-btn hh-btn-primary">Lọc dữ liệu</button>

            <?php if ($keyword !== ''): ?>
                <a href="admin.php<?= isset($_GET['page']) ? '?page=' . urlencode($_GET['page']) : '' ?>" class="hh-btn hh-btn-light">Đặt lại</a>
            <?php endif; ?>
        </form>

        <div class="hh-table-wrap">
            <table class="hh-table">
                <thead>
                    <tr>
                        <th>Mã người dùng</th>
                        <th>Tên khách hàng</th>
                        <th>Số điện thoại</th>
                        <th>Địa chỉ</th>
                        <th>Email</th>
                        <th>Ngày đăng ký</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['hoten'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['sdt'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['diachi'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['ngaytao'] ?? '') ?></td>
                            <td>
                                <span class="hh-status hh-status-<?= $row['trangthai'] === 'hoatdong' ? 'green' : ($row['trangthai'] === 'khoa' ? 'red' : 'gold') ?>">
                                    <?= htmlspecialchars($row['trangthai'] ?? '') ?>
                                </span>
                            </td>
                            <td style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <a href="?page=userManagement&edit_id=<?= (int)$row['id'] ?>#userForm"
                                    style="background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">
                                    Sửa
                                </a>

                                <?php if (($row['trangthai'] ?? '') === 'khoa'): ?>
                                    <a href="process_blockUser.php?id=<?= $row['id'] ?>&trangthai=hoatdong"
                                        onclick="return confirm('Bạn có chắc chắn muốn MỞ KHÓA tài khoản này?')"
                                        style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">
                                        Mở khóa
                                    </a>
                                <?php else: ?>
                                    <a href="process_blockUser.php?id=<?= $row['id'] ?>&trangthai=khoa"
                                        onclick="return confirm('Bạn có chắc chắn muốn KHÓA tài khoản này?')"
                                        style="background: #dc3545; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">
                                        Khóa
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Phân trang luôn hiển thị -->
<?php $query_q = ($keyword !== '') ? '&q=' . urlencode($keyword) : ''; ?>
<div class="pagination">
    <?php if ($page > 1) { ?>
        <a href="?page=userManagement&page_num=<?= $page - 1 ?><?= $query_q ?>">
           &laquo;
        </a>
    <?php } ?>

    <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
        <a href="?page=userManagement&page_num=<?= $i ?><?= $query_q ?>"
            class="<?= ($page == $i) ? 'active' : '' ?>">
            <?= $i ?>
        </a>
    <?php } ?>

    <?php if ($page < $total_pages) { ?>
        <a href="?page=userManagement&page_num=<?= $page + 1 ?><?= $query_q ?>">
           &raquo;
        </a>
    <?php } ?>
</div>