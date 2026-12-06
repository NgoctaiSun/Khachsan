<?php
require_once __DIR__ . '/../connect.php';
require_once 'check_permission.php';

checkRole(['admin']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

// ========================================
// 1. XỬ LÝ XÓA LIÊN HỆ BẰNG POST
// ========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'xoa_lien_he'
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Yêu cầu không hợp lệ.');
    }

    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt_del = $conn->prepare(
            "DELETE FROM lienhe WHERE id = ?"
        );

        $stmt_del->bind_param("i", $id);

        if ($stmt_del->execute()) {
            $_SESSION['contact_message'] = 'Xóa liên hệ thành công!';
        } else {
            $_SESSION['contact_message'] = 'Không thể xóa liên hệ.';
        }

        header("Location: admin.php?page=contactManagement");
        exit;
    }
}

if (isset($_SESSION['contact_message'])) {
    $message = $_SESSION['contact_message'];
    unset($_SESSION['contact_message']);
}

// ========================================
// 2. LẤY CHI TIẾT LIÊN HỆ
// ========================================

$detail = null;

$detailId = (int)($_GET['detail_id'] ?? 0);

if ($detailId > 0) {
    $stmt_detail = $conn->prepare(
        "SELECT * FROM lienhe WHERE id = ? LIMIT 1"
    );

    $stmt_detail->bind_param("i", $detailId);
    $stmt_detail->execute();

    $detail = $stmt_detail->get_result()->fetch_assoc();
}

// ========================================
// 3. THỐNG KÊ
// ========================================

$countResult = $conn->query(
    "SELECT COUNT(*) AS total FROM lienhe"
);

$stats = $countResult->fetch_assoc();

// ========================================
// 4. TÌM KIẾM
// ========================================

$keyword = trim($_GET['q'] ?? '');

$where_sql = " WHERE 1=1";

$params = [];
$types = "";

if ($keyword !== '') {

    $where_sql .= " AND (hoten LIKE ? OR email LIKE ?)";

    $searchTerm = "%{$keyword}%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= "ss";
}

// ========================================
// 5. PHÂN TRANG
// ========================================

$limit = 10;

$page = max(1, (int)($_GET['page_num'] ?? 1));

// Đếm dữ liệu
$sql_count = "SELECT COUNT(*) AS total FROM lienhe" . $where_sql;

$stmt_count = $conn->prepare($sql_count);

if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}

$stmt_count->execute();

$total_records = (int)$stmt_count->get_result()
    ->fetch_assoc()['total'];

$total_pages = (int)ceil($total_records / $limit);

if ($total_pages > 0 && $page > $total_pages) {
    $page = $total_pages;
}

$start = ($page - 1) * $limit;

// ========================================
// 6. LẤY DANH SÁCH LIÊN HỆ
// ========================================

$sql = "
    SELECT *
    FROM lienhe
    $where_sql
    ORDER BY id DESC
    LIMIT ?, ?
";

$stmt = $conn->prepare($sql);

$list_params = array_merge($params, [$start, $limit]);
$list_types = $types . "ii";

$stmt->bind_param($list_types, ...$list_params);

$stmt->execute();

$result = $stmt->get_result();

?>

<div class="hh-page">
    <div class="hh-page-heading">
        <div>
            <span class="hh-eyebrow">HARMONY HOTEL / ADMIN</span>
            <h1>Quản lý liên hệ</h1>
            <p>Theo dõi tình trạng và thông tin liên hệ trong khách sạn.</p>
        </div>
    </div>

    <div class="hh-stat-grid">
        <div class="hh-stat-card"><span>Tổng số liên hệ</span><strong><?= (int)$stats['total'] ?></strong><small>Toàn hệ thống</small></div>
    </div>
    <section class="hh-card">
        <div class="hh-card-heading">
            <h2>Danh sách liên hệ</h2>
        </div>
        <form method="GET" action="admin.php" class="hh-filter-bar">
            <!-- Giữ lại tên page hiện tại trên URL để không bị đá ra trang chủ khi submit -->
            <?php if (isset($_GET['page'])): ?>
                <input type="hidden" name="page" value="<?= htmlspecialchars($_GET['page']) ?>">
            <?php endif; ?>

            <!-- Ô nhập từ khóa tìm kiếm theo tên khách hoặc email -->
            <input type="text"
                name="q"
                placeholder="Nhập tên khách hàng hoặc email..."
                value="<?= htmlspecialchars($keyword) ?>">

            <button type="submit" class="hh-btn hh-btn-primary">Lọc dữ liệu</button>

            <!-- Nút xóa bộ lọc, chỉ hiện khi đang có từ khóa tìm kiếm -->
            <?php if ($keyword !== ''): ?>
                <a href="admin.php<?= isset($_GET['page']) ? '?page=' . urlencode($_GET['page']) : '' ?>" class="hh-btn hh-btn-light">Đặt lại</a>
            <?php endif; ?>
        </form>
        <div class="hh-table-wrap">
            <table class="hh-table">
                <tr>
                    <th>Mã liên hệ</th>
                    <th>Họ và tên</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>

                    <th>Thời gian</th>
                    <th>Thao tác</th>
                </tr>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['id'] ?? ''; ?></td>
                        <td><?php echo $row['hoten'] ?? ''; ?></td>
                        <td><?php echo $row['email'] ?? ''; ?></td>
                        <td><?php echo $row['sdt'] ?? ''; ?></td>

                        <td><?php echo $row['thoigian'] ?? ''; ?></td>
                        <td>
                            <div class="hh-action-group">

                                <!-- XEM CHI TIẾT -->
                                <a href="admin.php?page=contactManagement&detail_id=<?= (int)$row['id'] ?>"
                                    class="hh-btn hh-btn-light">
                                    Xem chi tiết
                                </a>

                                <!-- XÓA LIÊN HỆ -->
                                <form method="POST"
                                    onsubmit="return confirm('Bạn có chắc chắn muốn xóa liên hệ này?')">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= e($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="action"
                                        value="xoa_lien_he">

                                    <input type="hidden" name="id"
                                        value="<?= (int)$row['id'] ?>">

                                    <button type="submit" class="hh-btn hh-btn-danger">
                                        Xóa
                                    </button>

                                </form>

                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </section>

</div>

<!-- Modal Popup Form -->
<?php if ($detail): ?>
    <div id="popup" class="show" style="display: flex !important; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); z-index: 99999; align-items: center; justify-content: center;">
        <div class="popup-content" style="background: #fff; width: 90%; max-width: 550px; border-radius: 8px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.25); position: relative; max-height: 90vh; overflow-y: auto;">

            <div class="popup-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 12px; margin-bottom: 16px;">
                <h3 style="margin: 0;">CHI TIẾT LIÊN HỆ #<?= (int)($detail['id'] ?? 0) ?></h3>
                <a href="admin.php?page=contactManagement" class="close-btn" style="font-size: 24px; text-decoration: none; color: #333; line-height: 1;">&times;</a>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label style="display: block; font-weight: 600; margin-bottom: 4px;">Khách hàng</label>
                <input type="text" value="<?= e($detail['hoten'] ?? '') ?>" readonly style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label style="display: block; font-weight: 600; margin-bottom: 4px;">Email</label>
                <input type="text" value="<?= e($detail['email'] ?? '') ?>" readonly style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label style="display: block; font-weight: 600; margin-bottom: 4px;">Số điện thoại</label>
                <input type="text" value="<?= e($detail['sdt'] ?? '') ?>" readonly style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
            </div>

            <?php if (!empty($detail['diachi'])): ?>
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 4px;">Địa chỉ</label>
                    <input type="text" value="<?= e($detail['diachi']) ?>" readonly style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
                </div>
            <?php endif; ?>

            <div class="form-group" style="margin-bottom: 12px;">
                <label style="display: block; font-weight: 600; margin-bottom: 4px;">Nội dung liên hệ</label>
                <textarea rows="5" readonly style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;"><?= e($detail['noidung'] ?? $detail['tinnhan'] ?? $detail['message'] ?? '') ?></textarea>
            </div>

            <div class="form-group" style="margin-bottom: 16px;">
                <label style="display: block; font-weight: 600; margin-bottom: 4px;">Thời gian</label>
                <input type="text" value="<?= e($detail['thoigian'] ?? '') ?>" readonly style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
            </div>

            <div class="popup-actions" style="text-align: right;">
                <a href="admin.php?page=contactManagement" class="hh-btn hh-btn-light">Đóng</a>
            </div>

        </div>
    </div>
<?php elseif ($detailId > 0): ?>
    <script>
        alert('Không tìm thấy thông tin liên hệ!');
    </script>
<?php endif; ?>
<div class="pagination">

    <?php if ($page > 1) { ?>
        <a href="?page=contactManagement&page_num=<?= $page - 1 ?>">
            &laquo;
        </a>
    <?php } ?>

    <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
        <a href="?page=contactManagement&page_num=<?= $i ?>"
            class="<?= ($page == $i) ? 'active' : '' ?>">
            <?= $i ?>
        </a>
    <?php } ?>

    <?php if ($page < $total_pages) { ?>
        <a href="?page=contactManagement&page_num=<?= $page + 1 ?>">
            &raquo;
        </a>
    <?php } ?>

</div>