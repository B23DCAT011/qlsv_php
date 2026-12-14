<?php

/**
 * Lớp cha của mọi model. Model là nơi DUY NHẤT viết câu SQL.
 */
abstract class Model
{
    protected PDO $db;

    /** Tên bảng, model con khai báo lại */
    protected string $table = '';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function count(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();
    }

    /**
     * Chạy truy vấn có phân trang.
     * Trả về ['items', 'total', 'page', 'totalPages', 'offset'].
     */
    protected function paginateQuery(string $countSql, string $selectSql, array $params, int $page, int $perPage): array
    {
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);
        $offset     = ($page - 1) * $perPage;

        // LIMIT/OFFSET là số nguyên đã ép kiểu nên ghép thẳng vào SQL được
        // (truyền qua execute() sẽ bị PDO bọc thành chuỗi '10' và gây lỗi cú pháp)
        $stmt = $this->db->prepare("$selectSql LIMIT $perPage OFFSET $offset");
        $stmt->execute($params);

        return [
            'items'      => $stmt->fetchAll(),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'offset'     => $offset,
        ];
    }

    /** Lấy 1 giá trị chuỗi từ mảng input (VD $_POST), đã trim */
    protected static function str(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /** Chuỗi rỗng -> NULL khi lưu vào CSDL */
    protected static function nullIfEmpty(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
