<?php

/**
 * Quản lý kết nối PDO dùng chung (chỉ kết nối 1 lần cho mỗi request).
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            // DB_PORT không bắt buộc: không định nghĩa thì dùng cổng mặc định 3306
            $port = defined('DB_PORT') ? ';port=' . DB_PORT : '';
            $dsn  = 'mysql:host=' . DB_HOST . $port . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lỗi SQL sẽ ném exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch ra mảng kết hợp
            ]);
        }

        return self::$pdo;
    }
}
