
<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../connect.php';

if (!isset($_SESSION['id'])) {
    echo '<div class="hh-alert hh-error">Vui lòng đăng nhập để xem hồ sơ.</div>';
    return;
}

$id = (int)$_SESSION['id'];
$message = '';
$user = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoten = trim($_POST['hoten'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $diachi = trim($_POST['diachi'] ?? '');

    if ($hoten === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="hh-alert hh-error">Vui lòng nhập họ tên và email hợp lệ.</div>';
    } else {
        $check = $conn->prepare("SELECT id FROM taikhoan WHERE email=? AND id<>? LIMIT 1");
        $check->bind_param("si", $email, $id);
        $check->execute();
        $duplicate = $check->get_result()->fetch_assoc();
        $check->close();

        if ($duplicate) {
            $message = '<div class="hh-alert hh-error">Email này đã được sử dụng bởi tài khoản khác.</div>';
        } else {
            $update = $conn->prepare(
                "UPDATE taikhoan SET hoten=?, email=?, sdt=?, diachi=? WHERE id=?"
            );
            $update->bind_param("ssssi", $hoten, $email, $sdt, $diachi, $id);

            if ($update->execute()) {
                $_SESSION['user'] = $hoten;
                $message = '<div class="hh-alert hh-success">Cập nhật hồ sơ thành công!</div>';
            } else {
                $message = '<div class="hh-alert hh-error">Không thể cập nhật hồ sơ. Vui lòng thử lại.</div>';
            }
            $update->close();
        }
    }
}

$stmt = $conn->prepare("SELECT id, hoten, email, sdt, diachi, ngaytao, vaitro, trangthai FROM taikhoan WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo '<div class="hh-alert hh-error">Không tìm thấy tài khoản.</div>';
    return;
}

$initial = mb_strtoupper(mb_substr($user['hoten'], 0, 1, 'UTF-8'), 'UTF-8');
// LẤY LỊCH SỬ ĐẶT PHÒNG CỦA KHÁCH HÀNG
$bookingSql = "
    SELECT
        d.id,
        d.ngaynhan,
        d.ngaytra,
        d.sokhach,
        d.tongtien,
        d.trangthai,
        d.thoigiandat,
        p.sophong,
        lp.tenphong
    FROM datphong d
    JOIN phong p ON p.id = d.id_phong
    JOIN loaiphong lp ON lp.id = p.id_loaiphong
    WHERE d.id_taikhoan = ?
    ORDER BY d.thoigiandat DESC
";

$bookingStmt = $conn->prepare($bookingSql);
$bookingStmt->bind_param("i", $id);
$bookingStmt->execute();
$bookings = $bookingStmt->get_result();
?>

<div class="hh-page">
    <div class="hh-page-heading">
        <div>
            <span class="hh-eyebrow">HARMONY HOTEL</span>
            <h1>Hồ sơ cá nhân</h1>
            <p>Quản lý thông tin và tài khoản của bạn.</p>
        </div>
    </div>

    <?= $message ?>

    <div class="hh-profile-layout">
        <section class="hh-card hh-profile-side">
            <div class="hh-avatar"><?= htmlspecialchars($initial) ?></div>
            <h2><?= htmlspecialchars($user['hoten']) ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <span class="hh-role"><?= htmlspecialchars($user['vaitro']) ?></span>
            <div class="hh-profile-meta">
                <div><span>Mã tài khoản</span><strong>#<?= (int)$user['id'] ?></strong></div>
                <div><span>Ngày tham gia</span><strong><?= htmlspecialchars($user['ngaytao']) ?></strong></div>
                <div><span>Trạng thái</span><strong><?= htmlspecialchars($user['trangthai']) ?></strong></div>
            </div>
        </section>

        <section class="hh-card">
            <div class="hh-card-heading">
                <div>
                    <span class="hh-eyebrow">PERSONAL INFORMATION</span>
                    <h2>Thông tin tài khoản</h2>
                </div>
                <span class="hh-heading-icon">✦</span>
            </div>

            <form method="post" class="hh-form">
                <div class="hh-form-grid">
                    <div class="hh-field">
                        <label>Họ và tên</label>
                        <input name="hoten" required maxlength="255"
                               value="<?= htmlspecialchars($user['hoten']) ?>">
                    </div>
                    <div class="hh-field">
                        <label>Email</label>
                        <input type="email" name="email" required
                               value="<?= htmlspecialchars($user['email']) ?>">
                    </div>
                    <div class="hh-field">
                        <label>Số điện thoại</label>
                        <input name="sdt" maxlength="20"
                               value="<?= htmlspecialchars($user['sdt']) ?>">
                    </div>
                    <div class="hh-field">
                        <label>Địa chỉ</label>
                        <input name="diachi" maxlength="255"
                               value="<?= htmlspecialchars($user['diachi']) ?>">
                    </div>
                </div>

                <div class="hh-form-actions">
                    <button class="hh-btn hh-btn-primary" type="submit">Lưu thay đổi</button>
                </div>
            </form>
        </section>
    </div>
</div>
    <!-- LỊCH SỬ ĐẶT PHÒNG -->
    <section class="hh-card hh-booking-history">

        <div class="hh-card-heading">
            <div>
                <span class="hh-eyebrow">BOOKING HISTORY</span>
                <h2>Lịch sử đặt phòng</h2>
                <p>Theo dõi những lần đặt phòng của bạn.</p>
            </div>
            <span class="hh-heading-icon">✦</span>
        </div>

        <?php if ($bookings->num_rows > 0): ?>

            <div class="hh-booking-list">

                <?php while ($booking = $bookings->fetch_assoc()): ?>

                    <?php
                    $status = $booking['trangthai'];

                    $statusClass = 'pending';

                    if ($status === 'Da xac nhan') {
                        $statusClass = 'confirmed';
                    } elseif ($status === 'Da nhan phong') {
                        $statusClass = 'checked-in';
                    } elseif ($status === 'Hoan tat') {
                        $statusClass = 'completed';
                    } elseif ($status === 'Huy') {
                        $statusClass = 'cancelled';
                    }
                    ?>

                    <div class="hh-booking-item">

                        <div class="hh-booking-top">
                            <div>
                                <span class="hh-booking-code">
                                    Mã đặt phòng #<?= (int)$booking['id'] ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($booking['tenphong']) ?>
                                </h3>

                                <p>
                                    Phòng số:
                                    <strong><?= htmlspecialchars($booking['sophong']) ?></strong>
                                </p>
                            </div>

                            <span class="hh-booking-status <?= $statusClass ?>">
                                <?= htmlspecialchars($status) ?>
                            </span>
                        </div>

                        <div class="hh-booking-details">

                            <div>
                                <span>Ngày nhận phòng</span>
                                <strong>
                                    <?= date('d/m/Y', strtotime($booking['ngaynhan'])) ?>
                                </strong>
                            </div>

                            <div>
                                <span>Ngày trả phòng</span>
                                <strong>
                                    <?= date('d/m/Y', strtotime($booking['ngaytra'])) ?>
                                </strong>
                            </div>

                            <div>
                                <span>Số khách</span>
                                <strong>
                                    <?= (int)$booking['sokhach'] ?> người
                                </strong>
                            </div>

                            <div>
                                <span>Ngày đặt</span>
                                <strong>
                                    <?= date('d/m/Y H:i', strtotime($booking['thoigiandat'])) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="hh-booking-bottom">
                            <span>Tổng thanh toán</span>

                            <strong>
                                <?= number_format((float)$booking['tongtien'], 0, ',', '.') ?>đ
                            </strong>
                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="hh-booking-empty">
                <div class="hh-empty-icon">⌂</div>
                <h3>Bạn chưa có đơn đặt phòng nào</h3>
                <p>Những đơn đặt phòng của bạn sẽ xuất hiện tại đây.</p>
            </div>

        <?php endif; ?>

    </section>
