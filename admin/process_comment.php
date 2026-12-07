<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../connect.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. Admin duyệt ẩn/hiện bình luận
if (isset($_GET['id']) && ($action === 'dangan' || $action === 'danghienthi')) {
    $id = intval($_GET['id']);
    $trangthai_moi = $_GET['action'];

    $stmt = $conn->prepare("UPDATE binhluan SET trangthai = ? WHERE id = ?");
    $stmt->bind_param("si", $trangthai_moi, $id);
    if ($stmt->execute()) {
        header("Location: admin.php?page=commentManagement&msg=success");
        exit();
    } else {
        echo "Lỗi khi cập nhật: " . $conn->error;
    }
    $stmt->close();
} 
// 2. Admin xóa bình luận
elseif ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM binhluan WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: admin.php?page=commentManagement&msg=success");
        exit();
    } else {
        echo "Lỗi xóa dữ liệu: " . $conn->error;
    }
    $stmt->close();
}
// 3. Admin phản hồi bình luận
elseif ($action === 'reply' && isset($_POST['id_binhluan'])) {
    $id_binhluan = (int)$_POST['id_binhluan'];
    $phanhoi_admin = trim($_POST['phanhoi_admin'] ?? '');
    
    $stmt = $conn->prepare("UPDATE binhluan SET phanhoi_admin = ?, ngayphanhoi = NOW() WHERE id = ?");
    $stmt->bind_param("si", $phanhoi_admin, $id_binhluan);
    if ($stmt->execute()) {
        header("Location: admin.php?page=commentManagement&msg=success");
        exit();
    } else {
        echo "Lỗi phản hồi: " . $conn->error;
    }
    $stmt->close();
}
// 4. Các thao tác của Khách hàng (Thêm, Sửa, Xóa bình luận của chính mình)
elseif (in_array($action, ['binhluan', 'sua_binhluan', 'xoa_binhluan'], true)) {
    $id_loaiphong = (int)($_POST['id_loaiphong'] ?? 0);

    // Lấy ID tài khoản đang đăng nhập (hỗ trợ cả $_SESSION['id'] hoặc truy vấn từ $_SESSION['user'])
    $id_taikhoan = (int)($_SESSION['id'] ?? 0);
    if ($id_taikhoan <= 0 && !empty($_SESSION['user'])) {
        $uStmt = $conn->prepare("SELECT id FROM taikhoan WHERE hoten = ? LIMIT 1");
        $uStmt->bind_param("s", $_SESSION['user']);
        $uStmt->execute();
        if ($uRow = $uStmt->get_result()->fetch_assoc()) {
            $id_taikhoan = (int)$uRow['id'];
        }
        $uStmt->close();
    }

    // Thêm bình luận mới
    if ($action === 'binhluan' && $id_taikhoan > 0 && isset($_POST['noidung'])) {
        $id_phong = (int)($_POST['id_phong'] ?? 0);
        $id_datphong = (int)($_POST['id_datphong'] ?? 0);
        $noidung = trim($_POST['noidung'] ?? '');
        $sao = max(1, min(5, (int)($_POST['sao'] ?? 5)));

        if ($noidung !== '' && $id_phong > 0) {
            $stmt = $conn->prepare("INSERT INTO binhluan (id_taikhoan, id_datphong, id_phong, sao, noidung, ngaybinhluan, trangthai) VALUES (?, ?, ?, ?, ?, NOW(), 'danghienthi')");
            $stmt->bind_param("iiiis", $id_taikhoan, $id_datphong, $id_phong, $sao, $noidung);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: ../index.php?page=room_detail&id=" . $id_loaiphong . "&msg=success");
        exit();
    }

    // Sửa bình luận
    if ($action === 'sua_binhluan' && $id_taikhoan > 0) {
        $id_binhluan = (int)($_POST['id_binhluan'] ?? 0);
        $sao = max(1, min(5, (int)($_POST['sao'] ?? 5)));
        $noidung = trim($_POST['noidung'] ?? '');

        if ($id_binhluan > 0 && $noidung !== '') {
            $stmt = $conn->prepare("UPDATE binhluan SET sao = ?, noidung = ? WHERE id = ? AND id_taikhoan = ?");
            $stmt->bind_param("isii", $sao, $noidung, $id_binhluan, $id_taikhoan);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: ../index.php?page=room_detail&id=" . $id_loaiphong . "&msg=updated");
        exit();
    }

    // Xóa bình luận
    if ($action === 'xoa_binhluan' && $id_taikhoan > 0) {
        $id_binhluan = (int)($_POST['id_binhluan'] ?? 0);

        if ($id_binhluan > 0) {
            $stmt = $conn->prepare("DELETE FROM binhluan WHERE id = ? AND id_taikhoan = ?");
            $stmt->bind_param("ii", $id_binhluan, $id_taikhoan);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: ../index.php?page=room_detail&id=" . $id_loaiphong . "&msg=deleted");
        exit();
    }

    // Dự phòng nếu chưa đăng nhập hoặc thiếu dữ liệu
    header("Location: ../index.php?page=room_detail&id=" . $id_loaiphong);
    exit();
} 
else {
    header("Location: admin.php?page=commentManagement");
    exit();
}
?>