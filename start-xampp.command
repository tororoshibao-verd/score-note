#!/bin/sh
# MacのXAMPPに入っているApacheとPHPで、この課題だけをローカルに公開する。
set -eu
cd "$(dirname "$0")"
project_dir=$(pwd -P)
xampp_dir=/Applications/XAMPP/xamppfiles
if [ ! -x "$xampp_dir/bin/httpd" ]; then
    echo "Mac版XAMPPを /Applications/XAMPP にインストールしてください。" >&2
    exit 1
fi

umask 077
mkdir -p "$project_dir/score-note-data"
run_dir=$(mktemp -d "${TMPDIR:-/tmp}/score-note.XXXXXXXX")
trap 'rm -rf "$run_dir"' EXIT
cat > "$run_dir/httpd.conf" <<EOF
ServerRoot "$xampp_dir"
ServerName 127.0.0.1
Listen 127.0.0.1:8187
DefaultRuntimeDir "$run_dir"
PidFile "$run_dir/httpd.pid"
ErrorLog /dev/stderr
LoadModule unixd_module modules/mod_unixd.so
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule php_module modules/libphp.so
User "#$(id -u)"
Group "#$(id -g)"
DocumentRoot "$project_dir/public"
<Directory />
    Require all denied
</Directory>
<Directory "$project_dir/public">
    Options None
    AllowOverride None
    Require all granted
</Directory>
DirectoryIndex index.php
TypesConfig etc/mime.types
<FilesMatch "\\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
php_admin_value session.save_path "$run_dir"
EOF

echo "スコア予想を開く   http://127.0.0.1:8187/score/"
echo "終了するには、このウィンドウで Control + C を押してください。"
"$xampp_dir/bin/httpd" -f "$run_dir/httpd.conf" -D FOREGROUND
