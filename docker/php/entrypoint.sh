#!/usr/bin/env sh
set -eu
envsubst < /opt/lab/lab.ini.tpl   > /usr/local/etc/php/conf.d/zz-lab.ini
envsubst < /opt/lab/pool.conf.tpl > /usr/local/etc/php-fpm.d/zz-pool.conf
su -s /bin/sh www-data -c "php artisan config:cache" >/dev/null
exec "$@"
