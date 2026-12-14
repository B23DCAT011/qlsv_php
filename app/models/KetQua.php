<?php

/**
 * Tính kết quả học tập: điểm chữ, điểm hệ 4, GPA, xếp loại, xếp hạng.
 * Lớp này KHÔNG truy vấn CSDL, chỉ xử lý mảng dữ liệu điểm được truyền vào
 * (tương tự một "service" thuần logic).
 *
 * Quy ước:
 *  - Môn đạt khi điểm tổng >= 4.0 (điểm D trở lên).
 *  - GPA = SUM(điểm hệ 4 × tín chỉ) / SUM(tín chỉ), chỉ tính các môn đã có điểm tổng.
 *  - GPA tích lũy: môn học nhiều lần thì lấy lần có điểm cao nhất.
 */
class KetQua
{
    public const DIEM_DAT = 4.0;

    /** Ngưỡng điểm thang 10 -> [điểm chữ, điểm hệ 4] (xét từ trên xuống) */
    private const THANG_DIEM = [
        [8.5, 'A',  4.0],
        [8.0, 'B+', 3.5],
        [7.0, 'B',  3.0],
        [6.5, 'C+', 2.5],
        [5.5, 'C',  2.0],
        [5.0, 'D+', 1.5],
        [4.0, 'D',  1.0],
        [0.0, 'F',  0.0],
    ];

    /** Ngưỡng GPA hệ 4 -> xếp loại học lực */
    private const XEP_LOAI = [
        [3.6, 'Xuất sắc'],
        [3.2, 'Giỏi'],
        [2.5, 'Khá'],
        [2.0, 'Trung bình'],
        [1.0, 'Yếu'],
        [0.0, 'Kém'],
    ];

    public static function diemChu(float $diem): string
    {
        return self::quyDoi($diem)[1];
    }

    public static function diemHe4(float $diem): float
    {
        return self::quyDoi($diem)[2];
    }

    public static function xepLoai(float $gpa): string
    {
        foreach (self::XEP_LOAI as [$min, $ten]) {
            if ($gpa >= $min) {
                return $ten;
            }
        }
        return 'Kém';
    }

    /** Bảng quy đổi để hiển thị trên giao diện */
    public static function bangQuyDoi(): array
    {
        return self::THANG_DIEM;
    }

    /** Bảng ngưỡng GPA -> xếp loại để hiển thị trên giao diện */
    public static function bangXepLoai(): array
    {
        return self::XEP_LOAI;
    }

    private static function quyDoi(float $diem): array
    {
        foreach (self::THANG_DIEM as $muc) {
            if ($diem >= $muc[0]) {
                return $muc;
            }
        }
        return self::THANG_DIEM[array_key_last(self::THANG_DIEM)];
    }

    /**
     * Tổng kết bảng điểm của MỘT sinh viên.
     * $rows: các dòng điểm (cần có ma_mh, ten_mh, hoc_ky, diem_tong, so_tin_chi), đã sắp theo học kỳ.
     *
     * Trả về:
     *  - hocKy: [ '2025-1' => ['rows' => [...], 'gpa', 'tinChi', 'tinChiDat'] ]
     *  - gpa, xepLoai, tinChiDaHoc, tinChiTichLuy (tích lũy, lấy lần học cao nhất)
     *  - noMon: các môn mà lần học cao nhất vẫn < 4.0
     */
    public static function tongKet(array $rows): array
    {
        $hocKy = [];
        $best  = [];    // ma_mh => lần học có điểm cao nhất

        foreach ($rows as $row) {
            $hk = $row['hoc_ky'];
            $hocKy[$hk] ??= ['rows' => [], 'diem4' => 0.0, 'tinChi' => 0, 'tinChiDat' => 0];

            $row['diem_chu'] = null;
            $row['diem_he4'] = null;

            if ($row['diem_tong'] !== null) {
                $diem = (float) $row['diem_tong'];
                $tc   = (int) $row['so_tin_chi'];

                $row['diem_chu'] = self::diemChu($diem);
                $row['diem_he4'] = self::diemHe4($diem);

                $hocKy[$hk]['diem4']  += $row['diem_he4'] * $tc;
                $hocKy[$hk]['tinChi'] += $tc;
                if ($diem >= self::DIEM_DAT) {
                    $hocKy[$hk]['tinChiDat'] += $tc;
                }

                $maMh = $row['ma_mh'];
                if (!isset($best[$maMh]) || $diem > $best[$maMh]['diem']) {
                    $best[$maMh] = [
                        'ma_mh'  => $maMh,
                        'ten_mh' => $row['ten_mh'] ?? $maMh,
                        'hoc_ky' => $hk,
                        'diem'   => $diem,
                        'tc'     => $tc,
                    ];
                }
            }

            $hocKy[$hk]['rows'][] = $row;
        }

        foreach ($hocKy as &$info) {
            $info['gpa'] = $info['tinChi'] > 0 ? round($info['diem4'] / $info['tinChi'], 2) : null;
            unset($info['diem4']);
        }
        unset($info);

        $tongDiem4 = 0.0;
        $tinChiDaHoc = 0;
        $tinChiTichLuy = 0;
        $noMon = [];

        foreach ($best as $mon) {
            $tongDiem4   += self::diemHe4($mon['diem']) * $mon['tc'];
            $tinChiDaHoc += $mon['tc'];
            if ($mon['diem'] >= self::DIEM_DAT) {
                $tinChiTichLuy += $mon['tc'];
            } else {
                $noMon[] = $mon;
            }
        }

        $gpa = $tinChiDaHoc > 0 ? round($tongDiem4 / $tinChiDaHoc, 2) : null;

        return [
            'hocKy'         => $hocKy,
            'gpa'           => $gpa,
            'xepLoai'       => $gpa === null ? null : self::xepLoai($gpa),
            'tinChiDaHoc'   => $tinChiDaHoc,
            'tinChiTichLuy' => $tinChiTichLuy,
            'noMon'         => $noMon,
        ];
    }

    /**
     * Xếp hạng nhiều sinh viên theo GPA.
     * $dsSinhVien: [['ma_sv', 'ho_ten', 'ma_lop'], ...]
     * $rows: điểm của các sinh viên đó (cần có ma_sv)
     * $hocKy: '' = GPA tích lũy, '2025-1' = GPA của riêng học kỳ đó
     *
     * Kết quả đã sắp xếp: GPA giảm dần, SV chưa có điểm ở cuối. Bằng GPA thì đồng hạng.
     */
    public static function xepHang(array $dsSinhVien, array $rows, string $hocKy = ''): array
    {
        $theoSinhVien = [];
        foreach ($rows as $row) {
            if ($hocKy === '' || $row['hoc_ky'] === $hocKy) {
                $theoSinhVien[$row['ma_sv']][] = $row;
            }
        }

        $ketQua = [];
        foreach ($dsSinhVien as $sv) {
            $tk = self::tongKet($theoSinhVien[$sv['ma_sv']] ?? []);
            $ketQua[] = $sv + [
                'gpa'           => $tk['gpa'],
                'xepLoai'       => $tk['xepLoai'],
                'tinChiDaHoc'   => $tk['tinChiDaHoc'],
                'tinChiTichLuy' => $tk['tinChiTichLuy'],
                'noMon'         => $tk['noMon'],
            ];
        }

        usort($ketQua, function (array $a, array $b): int {
            if ($a['gpa'] === null || $b['gpa'] === null) {
                return ($a['gpa'] === null) <=> ($b['gpa'] === null) ?: strcmp($a['ma_sv'], $b['ma_sv']);
            }
            return $b['gpa'] <=> $a['gpa'] ?: strcmp($a['ma_sv'], $b['ma_sv']);
        });

        $hang = null;
        $gpaTruoc = null;
        foreach ($ketQua as $i => &$sv) {
            if ($sv['gpa'] === null) {
                $sv['hang'] = null;
                continue;
            }
            if ($sv['gpa'] !== $gpaTruoc) {
                $hang = $i + 1;
                $gpaTruoc = $sv['gpa'];
            }
            $sv['hang'] = $hang;
        }
        unset($sv);

        return $ketQua;
    }
}
