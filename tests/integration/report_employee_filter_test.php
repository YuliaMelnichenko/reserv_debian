<?php

require_once __DIR__ . '/../../inc/employee_directory.php';
require_once __DIR__ . '/../../inc/workday_correction.php';

return function ($link) {
    $sessionBefore = $_SESSION ?? array();
    foreach (array(1, 201, 202, 203, 500) as $employeeId) {
        integration_seed_employee($link, $employeeId, 'Сотрудник ' . $employeeId);
    }
    test_assert_true(db_execute($link, 'UPDATE employees SET RELEVANCE = 0 WHERE ID = 202'), 'Inactive employee fixture must be stored');
    foreach (array(1, 201, 500) as $supervisorId) {
        foreach (array(202, 203) as $employeeId) {
            test_assert_true(db_execute(
                $link, "INSERT INTO `GROUPS` (USERID, SUPERVISORID, TYPE) VALUES (?, ?, '0')",
                'ii', array($employeeId, $supervisorId)
            ), 'Report group fixtures must be stored');
        }
    }

    try {
        foreach (array(1, 201, 500) as $supervisorId) {
            $_SESSION['ss_id'] = $supervisorId;
            $users = get_group_user_info_by_svID_for_report_ex($supervisorId, $link);
            test_assert_true(!in_array(202, $users[0], true), 'Inactive employees must be absent for every report access mode');
            test_assert_true(in_array(203, $users[0], true), 'Active supervised employees must remain in the report');
            test_assert_same(count($users[0]), count($users[1]), 'Report IDs and names must remain aligned');
            foreach ($users[0] as $index => $employeeId) {
                test_assert_true(strpos($users[1][$index], 'Сотрудник ' . $employeeId) === 0, 'Each report column must retain the correct employee name');
            }
        }
    } finally {
        $_SESSION = $sessionBefore;
    }

    test_assert_true(db_execute(
        $link,
        "INSERT INTO visiting (ID, user_id, in_dt, eat_start_dt, state) VALUES
            (10, 201, '2026-12-17 09:00:00', '2026-12-17 12:00:00', 3),
            (11, 203, '2026-12-17 10:00:00', '2026-12-17 13:00:00', 3),
            (12, 201, '2026-12-18 09:00:00', '2026-12-18 12:00:00', 3)"
    ), 'Correction shift fixtures must be created');
    $periodStart = '2026-12-18 00:00:00';
    $own = db_fetch_one(query_workday_correction_visit($link, 201, $periodStart, 'lunch', 10));
    test_assert_same(10, (int)$own['ID'], 'Correction must load the requested historical shift');
    test_assert_same(null, db_fetch_one(query_workday_correction_visit($link, 201, $periodStart, 'departure', 11)), 'Another employee shift must never be shown in the correction dialog');
    test_assert_same(null, db_fetch_one(query_workday_correction_visit($link, 201, $periodStart, 'lunch', 12)), 'Current-day marks must not appear as a previous-day correction');
    $latest = db_fetch_one(query_workday_correction_visit($link, 201, $periodStart, 'lunch'));
    test_assert_same(10, (int)$latest['ID'], 'Fallback must find the latest matching historical shift of the current employee');
};
