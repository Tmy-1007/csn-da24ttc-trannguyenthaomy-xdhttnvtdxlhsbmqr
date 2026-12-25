
<?php
require_once __DIR__ . '/../config/database.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$supplementId = (int)($_GET['supplement_id'] ?? $_POST['supplement_id'] ?? 0);

$error = '';
$success = false;
$supplement = null;
$case = null;

$maxFiles = 10;
$maxSize = 5 * 1024 * 1024;

$allowedExtensions = [
    'pdf'  => ['application/pdf'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'doc'  => ['application/msword'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ],
    'xls'  => ['application/vnd.ms-excel'],
    'xlsx' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ]
];

if (!preg_match('/^[a-f0-9]{64}$/', $token) || $supplementId <= 0) {
    $error = 'Đường dẫn gửi bổ sung không hợp lệ.';
} else {
    $stmt = $conn->prepare("
        SELECT
            csu.id AS supplement_id,
            csu.case_id,
            csu.request_note,
            csu.requested_at,
            c.case_code
        FROM case_supplements csu
        JOIN cases c ON c.id = csu.case_id
        WHERE c.tracking_token = ?
          AND csu.id = ?
          AND csu.status = 'PENDING'
        LIMIT 1
    ");
    $stmt->execute([$token, $supplementId]);
    $supplement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$supplement) {
        $error = 'Không tìm thấy yêu cầu bổ sung đang chờ hoặc yêu cầu đã được gửi.';
    } else {
        $case = $supplement;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $supplement) {
    $submitNote = trim($_POST['submit_note'] ?? '');
    $files = $_FILES['attachments'] ?? null;

    if (!$files || !isset($files['name']) || !is_array($files['name'])) {
        $error = 'Vui lòng chọn ít nhất một tập tin.';
    } else {
        $selectedFiles = [];

        foreach ($files['name'] as $i => $name) {
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $selectedFiles[] = $i;
        }

        if (count($selectedFiles) === 0) {
            $error = 'Vui lòng chọn ít nhất một tập tin.';
        } elseif (count($selectedFiles) > $maxFiles) {
            $error = 'Mỗi lần chỉ được gửi tối đa 10 tập tin.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $validatedFiles = [];

            foreach ($selectedFiles as $i) {
                $name = $files['name'][$i];
                $tmp = $files['tmp_name'][$i];
                $size = (int)$files['size'][$i];
                $uploadError = $files['error'][$i];

                if ($uploadError !== UPLOAD_ERR_OK) {
                    $error = 'Có tập tin tải lên không thành công.';
                    break;
                }

                if (!is_uploaded_file($tmp)) {
                    $error = 'Tập tin tải lên không hợp lệ.';
                    break;
                }

                if ($size <= 0 || $size > $maxSize) {
                    $error = 'Mỗi tập tin phải có dung lượng không quá 5 MB.';
                    break;
                }

                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                if (!isset($allowedExtensions[$extension])) {
                    $error = 'Định dạng tập tin không được hỗ trợ.';
                    break;
                }

                $mime = $finfo->file($tmp);

                if (!in_array($mime, $allowedExtensions[$extension], true)) {
                    $error = 'Nội dung tập tin không khớp với định dạng được chọn.';
                    break;
                }

                $validatedFiles[] = [
                    'tmp' => $tmp,
                    'original_name' => basename($name),
                    'extension' => $extension,
                    'mime' => $mime,
                    'size' => $size
                ];
            }

            if ($error === '') {
                $storageDir = dirname(__DIR__) . '/upload/supplements';

                if (!is_dir($storageDir) &&
                    !mkdir($storageDir, 0750, true) &&
                    !is_dir($storageDir)) {
                    $error = 'Không thể tạo thư mục lưu tập tin.';
                } else {
                    $savedPaths = [];

                    try {
                        $conn->beginTransaction();

                        // Khóa yêu cầu để tránh gửi trùng đồng thời
                        $stmt = $conn->prepare("
                            SELECT id
                            FROM case_supplements
                            WHERE id = ?
                              AND case_id = ?
                              AND status = 'PENDING'
                            FOR UPDATE
                        ");
                        $stmt->execute([
                            $supplement['supplement_id'],
                            $supplement['case_id']
                        ]);

                        if (!$stmt->fetchColumn()) {
                            throw new Exception('Yêu cầu bổ sung đã được xử lý.');
                        }

                        // Tạo lần gửi bổ sung
                        $stmt = $conn->prepare("
                            INSERT INTO case_supplement_submissions (
                                supplement_id,
                                submitted_by,
                                submitter_type,
                                submit_note
                            )
                            VALUES (?, NULL, 'APPLICANT', ?)
                        ");
                        $stmt->execute([
                            $supplement['supplement_id'],
                            $submitNote !== '' ? $submitNote : null
                        ]);

                        $submissionId = (int)$conn->lastInsertId();

                        // Lưu tập tin và thông tin vào attachments
                        $stmt = $conn->prepare("
                            INSERT INTO attachments (
                                case_id,
                                submission_id,
                                attachment_type,
                                original_name,
                                stored_name,
                                mime_type,
                                size_bytes,
                                uploaded_by,
                                uploader_type
                            )
                            VALUES (?, ?, 'SUPPLEMENT', ?, ?, ?, ?, NULL, 'APPLICANT')
                        ");

                        foreach ($validatedFiles as $file) {
                            $storedName = bin2hex(random_bytes(24))
                                . '.' . $file['extension'];

                            $destination = $storageDir . '/' . $storedName;

                            if (!move_uploaded_file($file['tmp'], $destination)) {
                                throw new Exception('Không thể lưu tập tin.');
                            }

                            $savedPaths[] = $destination;

                            $stmt->execute([
                                $supplement['case_id'],
                                $submissionId,
                                $file['original_name'],
                                $storedName,
                                $file['mime'],
                                $file['size']
                            ]);
                        }

                        // Đánh dấu yêu cầu đã được phụ huynh gửi
                        $stmt = $conn->prepare("
                            UPDATE case_supplements
                            SET status = 'SUBMITTED'
                            WHERE id = ?
                              AND status = 'PENDING'
                        ");
                        $stmt->execute([$supplement['supplement_id']]);

                        if ($stmt->rowCount() !== 1) {
                            throw new Exception('Không thể cập nhật trạng thái yêu cầu.');
                        }

                        $conn->commit();
                        $success = true;

                    } catch (Throwable $e) {
                        if ($conn->inTransaction()) {
                            $conn->rollBack();
                        }

                        foreach ($savedPaths as $path) {
                            if (is_file($path)) {
                                unlink($path);
                            }
                        }

                        error_log($e->getMessage());
                        $error = 'Không thể gửi tài liệu. Vui lòng kiểm tra và thử lại.';
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/style-supplements.css">
<link rel="stylesheet" href="/assets/css/style-workflow.css">
<title>Gửi bổ sung hồ sơ</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px 15px;
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #263445;
}

.container {
    max-width: 700px;
    margin: auto;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 18px;
    box-shadow: 0 2px 10px rgba(0,0,0,.05);
}

h2 {
    color: #1d4ed8;
    margin-top: 0;
}

label {
    display: block;
    font-weight: bold;
    margin-top: 18px;
}

textarea, input[type="file"] {
    width: 100%;
    margin-top: 8px;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-family: Arial, sans-serif;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

button, .back {
    display: inline-block;
    padding: 12px 18px;
    margin-top: 18px;
    border: 0;
    border-radius: 7px;
    text-decoration: none;
    cursor: pointer;
    font-size: 15px;
}

button {
    background: #2563eb;
    color: white;
    width: 100%;
}

.back {
    background: #e2e8f0;
    color: #263445;
}

.notice {
    background: #fff7ed;
    border-left: 4px solid #f59e0b;
    padding: 15px;
    border-radius: 6px;
    line-height: 1.6;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    border-radius: 7px;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 7px;
}

small {
    color: #64748b;
    line-height: 1.6;
}

@media(max-width: 600px) {
    .card {
        padding: 18px;
    }
}
</style>
</head>

<body>
<div class="container">

<div class="card">
    <h2>GỬI BỔ SUNG HỒ SƠ</h2>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">
            <strong>Gửi tài liệu thành công!</strong>
            <p>
                Nhà trường đã nhận được tài liệu bổ sung.
                Vui lòng chờ nhân viên kiểm tra.
            </p>
        </div>

        <a class="back"
           href="/track.php?token=<?= urlencode($token) ?>">
            Quay lại tra cứu hồ sơ
        </a>

    <?php elseif ($supplement): ?>

        <p>
            <strong>Mã hồ sơ:</strong>
            <?= htmlspecialchars($case['case_code']) ?>
        </p>

        <div class="notice">
            <strong>Nội dung nhà trường yêu cầu:</strong><br>
            <?= nl2br(htmlspecialchars($case['request_note'])) ?>
        </div>

        <form method="POST"
              enctype="multipart/form-data">

            <input type="hidden" name="token"
                   value="<?= htmlspecialchars($token) ?>">

            <input type="hidden" name="supplement_id"
                   value="<?= (int)$supplement['supplement_id'] ?>">

            <label>Ghi chú gửi kèm</label>
            <textarea name="submit_note"
                placeholder="Nhập ghi chú nếu cần..."></textarea>

            <label>Chọn tài liệu bổ sung</label>
            <input type="file"
                   name="attachments[]"
                   multiple
                   required
                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">

            <small>
                Được chọn tối đa 10 tập tin, mỗi tập tin không quá 5 MB.
                Hỗ trợ PDF, JPG, JPEG, PNG, DOC, DOCX, XLS và XLSX.
            </small>

            <button type="submit">
                Gửi tài liệu bổ sung
            </button>
        </form>

        <a class="back"
           href="/track.php?token=<?= urlencode($token) ?>">
            Quay lại tra cứu hồ sơ
        </a>

    <?php endif; ?>
</div>

</div>
</body>
</html>
