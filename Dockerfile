# Môi trường chạy web: Apache + PHP 8.2 (code dùng match, str_contains... nên cần PHP >= 8.0)
FROM php:8.2-apache

# pdo_mysql: kết nối MySQL/MariaDB. mbstring, openssl, iconv đã có sẵn trong image.
RUN docker-php-ext-install pdo_mysql

# Bật mod_rewrite và cho phép .htaccess hoạt động (Router cần mọi URL đi vào index.php)
RUN a2enmod rewrite \
 && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo 'RedirectMatch ^/$ /qlsv/' > /etc/apache2/conf-enabled/qlsv-redirect.conf

# Múi giờ và giới hạn upload (nhập điểm từ file CSV)
RUN { \
      echo 'date.timezone = Asia/Ho_Chi_Minh'; \
      echo 'upload_max_filesize = 10M'; \
      echo 'post_max_size = 12M'; \
    } > /usr/local/etc/php/conf.d/qlsv.ini

# Mã nguồn không copy vào image mà gắn (mount) từ máy thật trong docker-compose.yml,
# sửa code là thấy ngay, không cần build lại.
