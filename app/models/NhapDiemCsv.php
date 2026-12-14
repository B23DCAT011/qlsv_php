<?php

/**
 * Đọc và kiểm tra file CSV điểm của 1 lớp, 1 môn, 1 học kỳ (không chạy SQL).
 *
 * Định dạng: dòng đầu là tiêu đề, cần cột "Mã SV" và ít nhất 1 cột điểm
 * (Chuyên cần / Giữa kỳ / Cuối kỳ). Cột lạ bị bỏ qua, nên file do chức năng
 * "Xuất CSV" tạo ra dùng lại được làm file mẫu.
 *
 * Quy tắc: ô điểm trống hoặc thiếu cả cột = GIỮ NGUYÊN điểm cũ (nhập file không xóa điểm).
 */
class NhapDiemCsv
{
    public const MAX_BYTES = 1048576;   // 1 MB
    public const MAX_ROWS  = 1000;

    /** Tên cột chấp nhận (viết thường) => khóa nội bộ */
    private const COT = [
        'mã sv' => 'ma_sv', 'ma sv' => 'ma_sv', 'ma_sv' => 'ma_sv', 'masv' => 'ma_sv',
        'mã sinh viên' => 'ma_sv', 'ma sinh vien' => 'ma_sv',
        'họ tên' => 'ho_ten', 'ho ten' => 'ho_ten', 'ho_ten' => 'ho_ten', 'họ và tên' => 'ho_ten',
        'chuyên cần' => 'cc', 'chuyen can' => 'cc', 'cc' => 'cc', 'diem_chuyen_can' => 'cc',
        'giữa kỳ' => 'gk', 'giữa kì' => 'gk', 'giua ky' => 'gk', 'gk' => 'gk', 'diem_giua_ky' => 'gk',
        'cuối kỳ' => 'ck', 'cuối kì' => 'ck', 'cuoi ky' => 'ck', 'ck' => 'ck', 'diem_cuoi_ky' => 'ck',
    ];

    /** Kiểm tra file tải lên ($_FILES['file']). Trả về thông báo lỗi hoặc null */
    public static function checkUpload($file): ?string
    {
        if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
            return 'Vui lòng chọn file CSV.';
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return 'Vui lòng chọn file CSV.';
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File quá lớn (tối đa 1 MB).';
            default:
                return 'Tải file lên thất bại, vui lòng thử lại.';
        }

        if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'csv') {
            return 'Chỉ nhận file .csv. Với file Excel (.xlsx), hãy chọn File → Save As → "CSV UTF-8".';
        }
        if ($file['size'] > self::MAX_BYTES) {
            return 'File quá lớn (tối đa 1 MB).';
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return 'File tải lên không hợp lệ.';
        }

        return null;
    }

    /**
     * Đọc file thành các dòng dữ liệu.
     * Trả về [['line' => số dòng, 'ma_sv', 'ho_ten', 'cc', 'gk', 'ck' (chuỗi gốc)], ...]
     * Ném InvalidArgumentException với thông báo dễ hiểu nếu file sai định dạng.
     */
    public static function read(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);   // bỏ BOM do Excel thêm vào

        if (trim($content) === '') {
            throw new InvalidArgumentException('File rỗng.');
        }
        if (!mb_check_encoding($content, 'UTF-8')) {
            throw new InvalidArgumentException(
                'File không ở mã hóa UTF-8 nên tiếng Việt sẽ bị lỗi. Trong Excel chọn File → Save As → "CSV UTF-8 (Comma delimited)".'
            );
        }

        // Excel máy cài tiếng Việt thường ngăn cột bằng dấu chấm phẩy => tự nhận diện theo dòng tiêu đề
        $firstLine = strtok($content, "\r\n");
        $counts = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
        $delimiter = array_search(max($counts), $counts, true);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $columns = self::mapColumns(fgetcsv($handle, 0, $delimiter, '"', '') ?: []);

        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            $cells = array_map(fn($c) => trim((string) $c), $cells);
            if (implode('', $cells) === '') {
                continue;   // bỏ dòng trống
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                throw new InvalidArgumentException('File có quá ' . self::MAX_ROWS . ' dòng dữ liệu.');
            }

            $row = ['line' => $line];
            foreach (['ma_sv', 'ho_ten', 'cc', 'gk', 'ck'] as $key) {
                $row[$key] = isset($columns[$key]) ? ($cells[$columns[$key]] ?? '') : '';
            }
            $row['ma_sv'] = strtoupper($row['ma_sv']);
            $rows[] = $row;
        }
        fclose($handle);

        if (!$rows) {
            throw new InvalidArgumentException('File không có dòng dữ liệu nào (chỉ có dòng tiêu đề).');
        }
        return $rows;
    }

    /** Tìm vị trí các cột cần dùng trong dòng tiêu đề: ['ma_sv' => 0, 'cc' => 2, ...] */
    private static function mapColumns(array $header): array
    {
        $columns = [];
        foreach ($header as $index => $name) {
            // "Chuyên cần (10%)" -> "chuyên cần"
            $name = mb_strtolower(trim(preg_replace(['/\(.*\)/u', '/\s+/u'], ['', ' '], (string) $name)));
            $key = self::COT[$name] ?? null;
            if ($key !== null && !isset($columns[$key])) {
                $columns[$key] = $index;
            }
        }

        if (!isset($columns['ma_sv'])) {
            throw new InvalidArgumentException('Dòng đầu tiên phải là tiêu đề và có cột "Mã SV".');
        }
        if (!array_intersect_key($columns, Diem::THANH_PHAN)) {
            throw new InvalidArgumentException('File cần ít nhất 1 cột điểm: "Chuyên cần", "Giữa kỳ" hoặc "Cuối kỳ".');
        }
        return $columns;
    }

    /**
     * Kiểm tra từng dòng và so với điểm đang có.
     * $dsLop:     sinh viên của lớp đang nhập [ma_sv => dòng sinhvien]
     * $tatCaSv:   mọi sinh viên [ma_sv => dòng sinhvien] (để báo "SV thuộc lớp khác")
     * $existing:  điểm hiện có [ma_sv => dòng diem]
     *
     * Mỗi dòng trả về có thêm: status (new | update | same | skip | error), errors, warnings,
     * old/new (điểm trước/sau khi nhập), input (điểm đọc từ file, null = giữ nguyên).
     */
    public static function validate(array $rows, string $maLop, array $dsLop, array $tatCaSv, array $existing): array
    {
        $seen = [];
        $summary = ['new' => 0, 'update' => 0, 'same' => 0, 'skip' => 0, 'error' => 0];

        foreach ($rows as &$row) {
            $row['errors'] = [];
            $row['warnings'] = [];
            $row['invalid'] = [];   // ô điểm sai: ['cc' => true, ...]
            $maSv = $row['ma_sv'];

            if ($maSv === '') {
                $row['errors'][] = 'Thiếu mã sinh viên.';
            } elseif (isset($seen[$maSv])) {
                $row['errors'][] = 'Trùng mã SV với dòng ' . $seen[$maSv] . '.';
            } elseif (!isset($tatCaSv[$maSv])) {
                $row['errors'][] = 'Mã SV không tồn tại.';
            } elseif (!isset($dsLop[$maSv])) {
                $row['errors'][] = 'Sinh viên thuộc lớp ' . $tatCaSv[$maSv]['ma_lop'] . ', không phải lớp ' . $maLop . '.';
            }
            if ($maSv !== '' && !isset($seen[$maSv])) {
                $seen[$maSv] = $row['line'];
            }

            // Họ tên trong file chỉ để đối chiếu, lệch thì cảnh báo (dễ do dán nhầm dòng)
            if (isset($dsLop[$maSv]) && $row['ho_ten'] !== ''
                && mb_strtolower($row['ho_ten']) !== mb_strtolower($dsLop[$maSv]['ho_ten'])) {
                $row['warnings'][] = 'Họ tên trong file là "' . $row['ho_ten'] . '", khác với hệ thống.';
            }

            $old = $existing[$maSv] ?? null;
            $row['old'] = null;
            $row['input'] = [];
            $row['new'] = [];
            foreach (Diem::THANH_PHAN as $key => $column) {
                [$value, $error] = Diem::parseScore($row[$key]);
                if ($error !== null) {
                    $row['errors'][] = self::tenCot($key) . ': ' . $error;
                    $row['invalid'][$key] = true;
                }
                $oldValue = $old && $old[$column] !== null ? (float) $old[$column] : null;
                $row['old'][$key] = $oldValue;
                $row['input'][$key] = $value;
                $row['new'][$key] = $value ?? $oldValue;   // ô trống = giữ điểm cũ
            }

            if ($row['errors']) {
                $row['status'] = 'error';
            } elseif (array_filter($row['input'], fn($v) => $v !== null) === []) {
                $row['status'] = 'skip';
            } elseif ($old === null) {
                $row['status'] = 'new';
            } else {
                $row['status'] = $row['new'] == $row['old'] ? 'same' : 'update';
            }
            $summary[$row['status']]++;
        }
        unset($row);

        return [
            'rows'    => $rows,
            'summary' => $summary,
            'missing' => array_values(array_diff(array_keys($dsLop), array_keys($seen))),
        ];
    }

    /** Điểm tổng dự kiến, giống cột tính sẵn diem_tong trong CSDL (thiếu 1 điểm thành phần = NULL) */
    public static function diemTong(array $diem): ?float
    {
        if (in_array(null, $diem, true)) {
            return null;
        }
        return round($diem['cc'] * 0.1 + $diem['gk'] * 0.3 + $diem['ck'] * 0.6, 1);
    }

    public static function tenCot(string $key): string
    {
        return ['cc' => 'Chuyên cần', 'gk' => 'Giữa kỳ', 'ck' => 'Cuối kỳ'][$key] ?? $key;
    }
}
