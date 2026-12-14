<?php

/**
 * Báo cáo: xếp hạng GPA theo lớp / toàn trường, theo học kỳ / tích lũy; danh sách nợ môn.
 */
class BaoCaoController extends AdminController
{
    // GET /admin/bao-cao?ma_lop=...&hoc_ky=...
    public function index(): void
    {
        [$maLop, $hocKy] = $this->readFilter();
        $xepHang = $this->xepHang($maLop, $hocKy);

        // Gom danh sách môn nợ của từng sinh viên thành từng dòng
        $dsNoMon = [];
        foreach ($xepHang as $sv) {
            foreach ($sv['noMon'] as $mon) {
                $dsNoMon[] = $mon + ['ma_sv' => $sv['ma_sv'], 'ho_ten' => $sv['ho_ten'], 'ma_lop' => $sv['ma_lop']];
            }
        }

        $this->view('baocao/index', [
            'pageTitle'  => 'Báo cáo',
            'activeMenu' => 'baocao',
            'maLop'      => $maLop,
            'hocKy'      => $hocKy,
            'dsLop'      => (new Lop())->all(),
            'dsHocKy'    => (new Diem())->hocKyOptions(),
            'xepHang'    => $xepHang,
            'dsNoMon'    => $dsNoMon,
        ]);
    }

    // GET /admin/bao-cao/xuat-csv?ma_lop=...&hoc_ky=...
    public function exportCsv(): void
    {
        [$maLop, $hocKy] = $this->readFilter();

        $rows = array_map(fn(array $sv): array => [
            $sv['hang'] ?? '',
            $sv['ma_sv'],
            $sv['ho_ten'],
            $sv['ma_lop'],
            $sv['tinChiDaHoc'],
            $sv['tinChiTichLuy'],
            $sv['gpa'] === null ? '' : number_format($sv['gpa'], 2),
            $sv['xepLoai'] ?? '',
            count($sv['noMon']),
        ], $this->xepHang($maLop, $hocKy));

        $this->csv(
            'xep-hang-' . ($maLop ?: 'toan-truong') . '-' . ($hocKy ?: 'tich-luy') . '.csv',
            ['Hạng', 'Mã SV', 'Họ tên', 'Lớp', 'TC đã học', 'TC đạt', 'GPA (hệ 4)', 'Xếp loại', 'Số môn nợ'],
            $rows
        );
    }

    /** ma_lop = '' là toàn trường, hoc_ky = '' là tích lũy */
    private function readFilter(): array
    {
        $maLop = is_string($_GET['ma_lop'] ?? null) ? trim($_GET['ma_lop']) : '';
        $hocKy = is_string($_GET['hoc_ky'] ?? null) ? trim($_GET['hoc_ky']) : '';

        if ($hocKy !== '' && !Diem::isValidHocKy($hocKy)) {
            $hocKy = '';
        }
        return [$maLop, $hocKy];
    }

    private function xepHang(string $maLop, string $hocKy): array
    {
        return KetQua::xepHang(
            (new SinhVien())->listBasic($maLop),
            (new Diem())->forReport($maLop),
            $hocKy
        );
    }
}
