<?php

class DashboardController extends AdminController
{
    // GET /admin
    public function index(): void
    {
        $stats = [
            ['label' => 'Sinh viên', 'icon' => 'bi-people',           'color' => 'primary', 'value' => (new SinhVien())->count()],
            ['label' => 'Lớp học',   'icon' => 'bi-collection',       'color' => 'violet',  'value' => (new Lop())->count()],
            ['label' => 'Môn học',   'icon' => 'bi-journal-bookmark', 'color' => 'warning', 'value' => (new MonHoc())->count()],
            ['label' => 'Lượt điểm', 'icon' => 'bi-clipboard-data',   'color' => 'success', 'value' => (new Diem())->count()],
        ];

        $diem = (new Diem())->forReport();

        // Phân bố điểm chữ của mọi lượt điểm đã có điểm tổng
        $phanBo = array_fill_keys(array_column(KetQua::bangQuyDoi(), 1), 0);
        $soLuotDat = 0;
        $soLuotCoDiem = 0;
        foreach ($diem as $row) {
            if ($row['diem_tong'] === null) {
                continue;
            }
            $soLuotCoDiem++;
            $phanBo[KetQua::diemChu((float) $row['diem_tong'])]++;
            if ((float) $row['diem_tong'] >= KetQua::DIEM_DAT) {
                $soLuotDat++;
            }
        }

        // Top 5 sinh viên GPA tích lũy cao nhất
        $xepHang = KetQua::xepHang((new SinhVien())->listBasic(), $diem);
        $top5 = array_slice(array_filter($xepHang, fn(array $sv): bool => $sv['gpa'] !== null), 0, 5);

        $this->view('admin/dashboard', [
            'pageTitle'  => 'Tổng quan',
            'activeMenu' => 'dashboard',
            'stats'      => $stats,
            'siSo'       => (new Lop())->siSoTheoLop(),
            'phanBo'     => $phanBo,
            'tiLeDat'    => $soLuotCoDiem > 0 ? round($soLuotDat * 100 / $soLuotCoDiem, 1) : null,
            'top5'       => $top5,
        ]);
    }
}
