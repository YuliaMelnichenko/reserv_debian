<?php

require_once __DIR__ . '/../../inc/report_work_locations.php';

return function ($link) {
    integration_seed_employee($link, 701, 'Удалённая работа');
    integration_seed_employee($link, 702, 'Другой сотрудник');
    $rows = array(
        array(701, '2026-07-20 09:00:00', '2026-07-20 12:00:00'),
        array(701, '2026-07-20 15:00:00', null),
        array(701, '2026-07-21 09:00:00', '2026-07-21 18:00:00'),
        array(701, '2021-07-20 09:00:00', null),
        array(702, '2026-07-20 09:00:00', '2026-07-20 18:00:00'),
    );
    foreach ($rows as $row) {
        test_assert_true(db_execute($link, 'INSERT INTO remote_work (user_id, supervisor_id, start_dt, stop_dt) VALUES (?, 1, ?, ?)', 'iss', $row), 'Remote report fixture must be stored');
    }
    $days = query_report_remote_work_by_day($link, 701, '2026-07-20', '2026-07-20');
    test_assert_same(array('2026-07-20'), array_keys($days), 'Report must fetch only the selected dates and employee');
    test_assert_same(2, count($days['2026-07-20']), 'All remote intervals of the selected day must be included');
    test_assert_same(null, $days['2026-07-20'][1]['stop_dt'], 'An active remote interval must retain its open end for safe clipping');
    $duration = get_report_work_location_durations(
        '2026-07-20 09:00:00', '2026-07-20 18:00:00',
        '2026-07-20 12:00:00', '2026-07-20 13:00:00', array(),
        0, 0, $days['2026-07-20']
    );
    test_assert_same(6 * 3600, $duration['remote'], 'Stored intervals must be summed and bounded by the recorded shift');
    test_assert_same(array(), query_report_remote_work_by_day($link, 701, '2026-07-22', '2026-07-22'), 'Old open remote records must not appear on later days');
};
