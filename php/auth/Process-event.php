<?php
/**
 * XỬ LÝ FORM TẠO / SỬA SỰ KIỆN (chỉ nhận POST từ trang Creat_events.php).
 *
 * Các bước: kiểm tra quyền -> kiểm tra dữ liệu -> lưu ảnh -> lưu database (transaction).
 *   - Có lỗi   : lưu dữ liệu đã nhập + lỗi vào session rồi quay lại form để hiện lỗi.
 *   - Thành công: chuyển sang "Sự kiện của tôi". Sự kiện luôn ở trạng thái "Chờ duyệt".
 * Trang Creat_events.php chỉ hiển thị form, không xử lý gì.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';   // tạo biến $pdo (kết nối MySQL)

require_login();
if (is_admin()) {
    redirect_to('php/pages/Admin_events.php'); // admin chỉ duyệt, không tạo sự kiện
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('php/pages/Creat_events.php');
}
csrf_check();

$userId  = (int) $_SESSION['user_id'];
$eventId = (int) ($_POST['id'] ?? 0); // có id = đang sửa
$isEdit  = $eventId > 0;

// Quay lại form nếu có lỗi (giữ nguyên id khi đang sửa)
$backToForm = 'php/pages/Creat_events.php' . ($isEdit ? '?id=' . $eventId : '');

// Khi sửa: phải là sự kiện của mình, chưa được duyệt và chưa có ai đăng ký (kiểm tra lại ở server)
if ($isEdit) {
    [$old, $problem] = load_editable_event($pdo, $eventId, $userId);
    if ($problem) {
        flash('error', $problem);
        redirect_to('php/pages/Myevents.php');
    }
}

$form   = [];
$errors = []; // tên ô => thông báo lỗi

// Đọc một ô dạng chuỗi (chặn trường hợp bị gửi dạng mảng)
$post = function (string $name): string {
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
};

$form['name']        = $post('name');
$form['category']    = $post('category');
$form['location']    = $post('location');
$form['start_time']  = $post('start_time');
$form['end_time']    = $post('end_time');
$form['sale_start']  = $post('sale_start');
$form['sale_end']    = $post('sale_end');
$form['bank_name']   = $post('bank_name');
$form['bank_number'] = preg_replace('/[\s.-]+/', '', $post('bank_number')); // bỏ khoảng trắng, dấu chấm, gạch
$form['bank_holder'] = $post('bank_holder');
$form['capacity']    = $post('capacity');
$form['description'] = $post('description');
$form['contact']     = $post('contact');

// Các dòng vé: ticket_name[], ticket_price[], ticket_qty[] (bỏ qua dòng để trống hoàn toàn)
$names  = (array) ($_POST['ticket_name'] ?? []);
$prices = (array) ($_POST['ticket_price'] ?? []);
$qtys   = (array) ($_POST['ticket_qty'] ?? []);
$form['tickets'] = [];
foreach ($names as $i => $name) {
    $row = [
        'name'  => trim((string) $name),
        'price' => trim((string) ($prices[$i] ?? '')),
        'qty'   => trim((string) ($qtys[$i] ?? '')),
    ];
    if ($row['name'] !== '' || $row['price'] !== '' || $row['qty'] !== '') {
        $form['tickets'][] = $row;
    }
}

// ----- Kiểm tra dữ liệu (server luôn phải kiểm tra lại, không tin trình duyệt) -----
if ($form['name'] === '' || mb_strlen($form['name'], 'UTF-8') > 255) {
    $errors['name'] = 'Tên sự kiện không được để trống và tối đa 255 ký tự.';
}
if (!isset(EVENT_CATEGORIES[$form['category']])) {
    $errors['category'] = 'Vui lòng chọn loại sự kiện.';
}
if ($form['location'] === '' || mb_strlen($form['location'], 'UTF-8') > 255) {
    $errors['location'] = 'Địa điểm không được để trống và tối đa 255 ký tự.';
}

$start = parse_datetime($form['start_time']);
$end   = parse_datetime($form['end_time']);
if (!$start) {
    $errors['start_time'] = 'Vui lòng chọn thời gian bắt đầu.';
} elseif ($start <= new DateTime('now')) {
    $errors['start_time'] = 'Thời gian bắt đầu phải ở tương lai.';
}
if (!$end) {
    $errors['end_time'] = 'Vui lòng chọn thời gian kết thúc.';
} elseif ($start && $end <= $start) {
    $errors['end_time'] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
}

// Thời gian bán vé: mở bán phải trước đóng bán, và phải đóng bán trước khi sự kiện kết thúc
$saleStart = parse_datetime($form['sale_start']);
$saleEnd   = parse_datetime($form['sale_end']);
if (!$saleStart) {
    $errors['sale_start'] = 'Vui lòng chọn ngày bắt đầu bán vé.';
}
if (!$saleEnd) {
    $errors['sale_end'] = 'Vui lòng chọn ngày kết thúc bán vé.';
} elseif ($saleStart && $saleEnd <= $saleStart) {
    $errors['sale_end'] = 'Ngày kết thúc bán vé phải sau ngày bắt đầu bán vé.';
} elseif ($end && $saleEnd > $end) {
    $errors['sale_end'] = 'Ngày kết thúc bán vé không được sau thời gian kết thúc sự kiện.';
}

$capacity = 0;
if (!ctype_digit($form['capacity']) || (int) $form['capacity'] < 1 || (int) $form['capacity'] > 1000000) {
    $errors['capacity'] = 'Số lượng tối đa phải là số nguyên từ 1 đến 1.000.000.';
} else {
    $capacity = (int) $form['capacity'];
}

if (mb_strlen($form['description'], 'UTF-8') > 5000) {
    $errors['description'] = 'Mô tả tối đa 5000 ký tự.';
}
if (mb_strlen($form['contact'], 'UTF-8') > 500) {
    $errors['contact'] = 'Thông tin liên hệ tối đa 500 ký tự.';
}

// Vé: cần ít nhất 1 loại; tổng số vé phát hành không vượt quá số lượng tối đa
$ticketErrors = [];
$totalQty     = 0;
foreach ($form['tickets'] as $i => $t) {
    $no = $i + 1;
    if ($t['name'] === '' || mb_strlen($t['name'], 'UTF-8') > 100) {
        $ticketErrors[] = "Vé #$no: tên không được để trống (tối đa 100 ký tự).";
    }
    if (!ctype_digit($t['price']) || (int) $t['price'] > 100000000) {
        $ticketErrors[] = "Vé #$no: giá phải là số từ 0 đến 100.000.000 (nhập 0 nếu miễn phí).";
    }
    if (!ctype_digit($t['qty']) || (int) $t['qty'] < 1) {
        $ticketErrors[] = "Vé #$no: số lượng phải là số nguyên từ 1 trở lên.";
    } else {
        $totalQty += (int) $t['qty'];
    }
}
if (!$form['tickets']) {
    $ticketErrors[] = 'Vui lòng thêm ít nhất 1 loại vé.';
} elseif ($capacity > 0 && $totalQty > $capacity) {
    $ticketErrors[] = "Tổng số vé ($totalQty) vượt quá số lượng tối đa ($capacity).";
}
if ($ticketErrors) {
    $errors['tickets'] = $ticketErrors;
}

// Tài khoản ngân hàng: bắt buộc nếu có vé thu phí; đã nhập một ô thì phải nhập đủ cả ba
$hasPaidTicket = false;
foreach ($form['tickets'] as $t) {
    if (ctype_digit($t['price']) && (int) $t['price'] > 0) {
        $hasPaidTicket = true;
    }
}
$bankFilled = $form['bank_name'] !== '' || $form['bank_number'] !== '' || $form['bank_holder'] !== '';
if ($hasPaidTicket || $bankFilled) {
    if ($form['bank_name'] === '' || mb_strlen($form['bank_name'], 'UTF-8') > 150) {
        $errors['bank_name'] = 'Vui lòng nhập tên ngân hàng (tối đa 150 ký tự).';
    }
    if (!ctype_digit($form['bank_number']) || strlen($form['bank_number']) < 6 || strlen($form['bank_number']) > 30) {
        $errors['bank_number'] = 'Số tài khoản chỉ gồm chữ số, từ 6 đến 30 số.';
    }
    if ($form['bank_holder'] === '' || mb_strlen($form['bank_holder'], 'UTF-8') > 150) {
        $errors['bank_holder'] = 'Vui lòng nhập tên chủ tài khoản (tối đa 150 ký tự).';
    }
}

// Ảnh: bắt buộc khi tạo mới; khi sửa KHÔNG được đổi ảnh (bỏ qua mọi file gửi lên)
$hasNewImage = !$isEdit && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;
if (!$hasNewImage && !$isEdit) {
    $errors['image'] = 'Vui lòng chọn ảnh sự kiện.';
}

// ----- Dữ liệu hợp lệ -> lưu ảnh rồi lưu database -----
$newImage = null;
if (!$errors && $hasNewImage) {
    [$newImage, $imageError] = save_event_image($_FILES['image']);
    if ($imageError) {
        $errors['image'] = $imageError;
    }
}

if (!$errors) {
    try {
        // Transaction: các bảng sukien, chitiet_sukien, loaive, hinhanh_sukien
        // hoặc cùng được lưu, hoặc không bảng nào được lưu (tránh lưu dở dang)
        $pdo->beginTransaction();

        // Tài khoản ngân hàng: dùng lại nếu người dùng đã có, chưa có thì tạo mới
        $bankId = null;
        if ($bankFilled) {
            $pdo->prepare(
                'INSERT INTO taikhoan_nganhang (ID_NguoiDung, TenNganHang, SoTaiKhoan, TenChuTaiKhoan)
                 VALUES (:uid, :bank, :number, :holder)
                 ON DUPLICATE KEY UPDATE TenChuTaiKhoan = VALUES(TenChuTaiKhoan), ID = LAST_INSERT_ID(ID)'
            )->execute(['uid' => $userId, 'bank' => $form['bank_name'], 'number' => $form['bank_number'], 'holder' => $form['bank_holder']]);
            $bankId = (int) $pdo->lastInsertId();
        }

        $values = [
            'name'     => $form['name'],
            'location' => $form['location'],
            'category' => $form['category'],
            'start'    => $start->format('Y-m-d H:i:s'),
            'end'      => $end->format('Y-m-d H:i:s'),
            'capacity' => $capacity,
            'saleopen' => $saleStart->format('Y-m-d H:i:s'),
            'saleclose' => $saleEnd->format('Y-m-d H:i:s'),
            'bank'     => $bankId,
        ];

        if ($isEdit) {
            // Sửa xong phải được admin duyệt lại -> đưa về "Chờ duyệt"
            $pdo->prepare(
                "UPDATE sukien
                 SET TenSuKien = :name, DiaDiem = :location, DanhMuc = :category,
                     ThoiGianBatDau = :start, ThoiGianKetThuc = :end, SoLuongToiDa = :capacity,
                     ThoiGianMoBan = :saleopen, ThoiGianDongBan = :saleclose, ID_TaiKhoanNganHang = :bank,
                     TrangThaiDuyet = 'pending', LyDoKhongDuyet = NULL, ID_NguoiDuyet = NULL,
                     NgayDuyet = NULL, NgayCapNhat = NOW()
                 WHERE ID = :id AND ID_NguoiTao = :uid"
            )->execute($values + ['id' => $eventId, 'uid' => $userId]);

            // Mô tả và vé được ghi lại từ đầu cho đơn giản
            $pdo->prepare('DELETE FROM chitiet_sukien WHERE ID_SuKien = :id')->execute(['id' => $eventId]);
            $pdo->prepare('DELETE FROM loaive WHERE ID_SuKien = :id')->execute(['id' => $eventId]);
            $savedId = $eventId;
        } else {
            $pdo->prepare(
                "INSERT INTO sukien
                    (TenSuKien, DiaDiem, DanhMuc, ThoiGianBatDau, ThoiGianKetThuc, ThoiGianMoBan, ThoiGianDongBan,
                     SoLuongToiDa, ID_NguoiTao, ID_TaiKhoanNganHang, TrangThaiDuyet)
                 VALUES (:name, :location, :category, :start, :end, :saleopen, :saleclose, :capacity, :uid, :bank, 'pending')"
            )->execute($values + ['uid' => $userId]);
            $savedId = (int) $pdo->lastInsertId();
        }

        $pdo->prepare('INSERT INTO chitiet_sukien (ID_SuKien, MoTaChiTiet, ThongTinLienHe) VALUES (:id, :description, :contact)')
            ->execute([
                'id'          => $savedId,
                'description' => $form['description'] !== '' ? $form['description'] : null,
                'contact'     => $form['contact'] !== '' ? $form['contact'] : null,
            ]);

        $insertTicket = $pdo->prepare(
            "INSERT INTO loaive (ID_SuKien, TenLoaiVe, GiaVe, SoLuongPhatHanh, TrangThai)
             VALUES (:id, :name, :price, :qty, 'active')"
        );
        foreach ($form['tickets'] as $t) {
            $insertTicket->execute(['id' => $savedId, 'name' => $t['name'], 'price' => (int) $t['price'], 'qty' => (int) $t['qty']]);
        }

        if ($newImage) {
            $pdo->prepare('DELETE FROM hinhanh_sukien WHERE ID_SuKien = :id')->execute(['id' => $savedId]);
            $pdo->prepare('INSERT INTO hinhanh_sukien (ID_SuKien, DuongDanAnh, LaAnhBia, ThuTu) VALUES (:id, :path, 1, 0)')
                ->execute(['id' => $savedId, 'path' => $newImage]);
        }

        $pdo->commit();

        flash('success', $isEdit
            ? 'Đã lưu thay đổi. Sự kiện đang chờ admin duyệt lại.'
            : 'Đã gửi sự kiện. Sự kiện đang chờ admin duyệt.');
        redirect_to('php/pages/Myevents.php');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        delete_upload($newImage); // lưu database lỗi thì bỏ luôn ảnh vừa tải lên
        error_log('Create event error: ' . $ex->getMessage());
        $errors['general'] = 'Có lỗi xảy ra khi lưu sự kiện. Vui lòng thử lại.';
    }
}

// Có lỗi: lưu lại những gì đã nhập + lỗi, rồi quay về form để hiển thị
$_SESSION['event_form'] = ['values' => $form, 'errors' => $errors];
redirect_to($backToForm);
