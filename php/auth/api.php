<?php
// Điểm vào duy nhất cho mọi request XMLHttpRequest của khu vực admin.
// Không in lỗi PHP ra phản hồi (làm hỏng JSON); lỗi được ghi vào error log.
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/AdminCore.php';

ApiRouter::dispatch();
