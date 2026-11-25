<?php
include 'connect.php';

$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

if ($keyword !== '') {
    $safeKeyword = '%' . mysqli_real_escape_string($conn, $keyword) . '%';
    
    // Chuyển từ khóa về dạng số thuần túy nếu người dùng nhập kiểu "2.000.000" hoặc "2,000,000"
    $numericKeyword = preg_replace('/[^0-9]/', '', $keyword);
    $safeNumeric = $numericKeyword !== '' ? '%' . mysqli_real_escape_string($conn, $numericKeyword) . '%' : $safeKeyword;

    $sql = "SELECT lp.*, GROUP_CONCAT(p.sophong ORDER BY p.sophong ASC SEPARATOR ', ') AS danh_sach_sophong
            FROM loaiphong lp
            LEFT JOIN phong p ON lp.id = p.id_loaiphong
            WHERE lp.trangthai = 'hoatdong' 
              AND (
                  lp.tenphong LIKE '$safeKeyword' 
                  OR lp.mota LIKE '$safeKeyword'
                  OR CAST(lp.sokhach AS CHAR) LIKE '$safeKeyword'
                  OR CAST(lp.gia AS CHAR) LIKE '$safeNumeric'
                  OR CAST(lp.dientich AS CHAR) LIKE '$safeKeyword'
                  OR p.sophong LIKE '$safeKeyword'
              )
            GROUP BY lp.id";
} else {
    $sql = "SELECT lp.*, GROUP_CONCAT(p.sophong ORDER BY p.sophong ASC SEPARATOR ', ') AS danh_sach_sophong
            FROM loaiphong lp
            LEFT JOIN phong p ON lp.id = p.id_loaiphong
            WHERE lp.trangthai = 'hoatdong'
            GROUP BY lp.id";
}

$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang chủ</title>
    <style>
        .home__flex {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
        }

        .home__item {
            width: 300px;
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            box-sizing: border-box;
        }

        .home__flex--tienich {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }

        .home__flex--tienich img {
            width: 300px;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
        }
    </style>
</head>

<body>
    <!-- 1. KHU VỰC BANNER CHỈNH SỬA SANG TRỌNG -->
    <div class="banner-wrapper">
        <img src="images/banner.jpg" class="banner-img" alt="ảnh bìa">
    </div>

    <!-- 2. THANH TÌM KIẾM THIẾT KẾ ĐAN XEN HÀI HÒA -->
    <div class="search-wrapper">
        <form action="index.php" method="GET" class="search-container">
            <input type="hidden" name="page" value="home">
            <span class="search-icon">🔍</span>
            <input type="search" name="keyword" class="search-input"
                value="<?= htmlspecialchars($keyword) ?>"
                placeholder="Tìm kiếm hạng phòng lý tưởng của bạn...">
            <button type="submit" class="search-btn">Tìm ngay</button>
        </form>
    </div>
    <h2 style="text-align: center; margin-top: 20px;">Hạng phòng của chúng tôi</h2>
    <h3 style="text-align: center; margin-top: 10px;">Chúng tôi cung cấp nhiều loại phòng với chất lượng tỉ mỉ, mang đến sự đa dạng phù hợp với mọi nhu cầu của quý khách.</h3>
   <?php if ($keyword !== ''): ?>
        <p style="text-align: center; margin-top: 15px; color: #475569;">
            Kết quả tìm kiếm cho từ khóa: <strong>"<?= htmlspecialchars($keyword) ?>"</strong>
            — <a href="index.php?page=home" style="color: #b38b4d; text-decoration: underline;">Xem tất cả phòng</a>
        </p>
    <?php endif; ?>

    <div class="home__flex">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php
            while ($row = mysqli_fetch_assoc($result)) {
                $id = $row['id'];
                $sqlDiscount = "SELECT * FROM khuyenmai WHERE id_loaiphong = $id and trangthai = 'dangapdung'";
                $resultDiscount = mysqli_query($conn, $sqlDiscount);
                $hasDiscount = ($resultDiscount && mysqli_num_rows($resultDiscount) > 0);

                // Tách chuỗi nhiều ảnh bằng dấu phẩy và lấy tấm đầu tiên làm ảnh đại diện
                $dsAnh = !empty($row['anhphong']) ? explode(',', $row['anhphong']) : [];
                $anhDaiDien = trim($dsAnh[0] ?? 'default.jpg');

                // Tự động thêm tiền tố "images/" nếu trong DB chỉ lưu tên file (VD: A1.jpg)
                if ($anhDaiDien !== '' && strpos($anhDaiDien, 'images/') !== 0) {
                    $anhDaiDien = 'images/' . ltrim($anhDaiDien, '/');
                }
            ?>
                <div class="home__item">
                    <!-- Thẻ chứa hình ảnh và nhãn giảm giá -->
                    <div style="position: relative; width: 100%; height: 200px;">
                        <img src="<?php echo htmlspecialchars($anhDaiDien); ?>"
                            alt="Ảnh phòng"
                            style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                        <!-- Thẻ giảm giá nằm ở góc trên bên phải ảnh -->
                        <?php if ($hasDiscount):
                            $discountData = mysqli_fetch_assoc($resultDiscount);
                        ?>
                            <div style="position: absolute; top: 10px; right: 10px; background: #ffebee; border: 1.5px solid #ff0000; padding: 4px 8px; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.15); z-index: 2; text-align: right;">
                                <span style="font-weight: bold; color: #dc3545; font-size: 13px; display: block;">Giảm giá <?= $discountData['phantramgiamgia'] ?>%</span>
                                <span style="font-style: italic; font-size: 11px; color: #555; display: block;">Đặt từ <?= $discountData['dem'] ?> đêm trở lên</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Thông tin phòng phía dưới ảnh -->
                    <h4 style="text-align: center; margin-top: 12px;">
                        <?php echo htmlspecialchars($row['tenphong']); ?>
                    </h4>

                    <p style="text-align: center; margin-top: 5px;">
                        👥 <strong>Số khách:</strong> <?php echo htmlspecialchars($row['sokhach']); ?> người
                    </p>
                    <p style="text-align: center; margin-top: 5px;">
                        📐 <strong>Diện tích:</strong> <?php echo htmlspecialchars($row['dientich']); ?> m²
                    </p>

                    <p style="text-align: center; margin-top: 5px; font-weight: bold; color: #b38b4d;">
                        Giá: <?php echo number_format($row['gia'], 0, ',', '.'); ?> đ
                    </p>

                    <div style="text-align: center; margin-top: 10px;">
                        <a href="index.php?page=room_detail&id=<?php echo $row['id']; ?>" class="btn-solid-gold">
                            Đặt phòng ngay
                        </a>
                    </div>
                </div>
            <?php } ?>
        <?php else: ?>
            <div style="text-align: center; padding: 30px; color: #64748b;">
                <p style="font-size: 16px;">Không tìm thấy hạng phòng nào phù hợp với từ khóa <strong>"<?= htmlspecialchars($keyword) ?>"</strong>.</p>
                <a href="index.php?page=home" class="btn-solid-gold" style="display: inline-block; margin-top: 10px;">Xem lại tất cả hạng phòng</a>
            </div>
        <?php endif; ?>
    </div>
    <h2 style="text-align: center; margin-top: 40px;">Tiện ích ngay tại khách sạn</h2>
    <h3 style="text-align: center; margin-top: 10px;">Chúng tôi cung cấp nhiều tiện ích đa dạng, từ hồ bơi,
        phòng tập gym, spa, nhà hàng, quán bar, đến các dịch vụ giải trí khác, nhằm mang đến trải nghiệm tuyệt vời cho quý khách.</h3>
    <div class="home__flex--tienich">

        <img src="images/hoboi.jpg" alt="tiện ích">
        <img src="images/spa.jpg" alt="tiện ích">
        <img src="images/nhahang.jpg" alt="tiện ích">
        <img src="images/gym.jpg" alt="tiện ích">
        <img src="images/bar.jpg" alt="tiện ích">
        <img src="images/vuon.jpg" alt="tiện ích">
    </div>

</body>

</html>