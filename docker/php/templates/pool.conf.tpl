[www]
pm = static
pm.max_children = ${LAB_FPM_WORKERS}
request_terminate_timeout = 60s
ping.path = /fpm-ping
