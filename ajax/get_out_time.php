<?php
require_once __DIR__ . '/../inc/session.php';
require_once __DIR__ . '/../inc/access.php';
require_ajax_auth();
ajax_text_headers();

require_once __DIR__ . '/../inc/workday_correction.php';
include_once __DIR__ . '/../php_tori/connect.php';

$userID = (int)$_SESSION['ss_id'];
$periodStart = $_SESSION['ss_startDTStr'] ?? date('Y-m-d 00:00:00');
$query = query_workday_correction_visit($link, $userID, $periodStart, 'departure', request_post_int('visit_id'));

if (!$query) {
    ajax_database_error($link, __FILE__ . ':' . __LINE__);
    exit;
}

echo render_workday_correction_dialog(db_fetch_one($query), $periodStart, $userID, 'departure');
