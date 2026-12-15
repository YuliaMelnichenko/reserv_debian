<?php

require_once __DIR__ . '/../../inc/overtime_repository.php';

return function ($link) {
    $employeeId = 721;
    integration_seed_employee($link, $employeeId, 'Переработки');
    test_assert_true(db_execute(
        $link,
        "INSERT INTO visiting (ID, user_id, in_dt, state)
         VALUES (721, ?, '2026-07-18 08:00:00', 3)",
        'i', array($employeeId)
    ), 'An unfinished weekend visit must not add worked hours');
    $fixtures = array(
        array('2026-07-18 09:00:00', '2026-07-18 11:00:00', 0),
        array('2026-07-19 09:00:00', '2026-07-19 09:30:00', 1),
        array('2026-07-18 12:00:00', '2026-07-18 13:00:00', -1),
        array('2026-07-18 14:00:00', '2026-07-18 15:00:00', 101),
        array('2026-07-20 10:00:00', '2026-07-20 12:00:00', 1),
        array('2026-07-21 08:00:00', '2026-07-21 18:00:00', 1),
        array('2026-07-24 23:00:00', '2026-07-25 02:00:00', 1),
        array('2026-07-25 22:00:00', '2026-07-26 00:00:00', 1),
    );

    foreach ($fixtures as $fixture) {
        test_assert_true(db_execute(
            $link,
            "INSERT INTO ADD_TIME (ADDDATE, SUIR, USERID, START_DT, STOP_DT, REASON,
                DESCRIPTION, SUPERVISORDESC, APPROVED, PAUSE_MODE)
             VALUES (?, -1, ?, ?, ?, 1, '', '', ?, 0)",
            'sissi',
            array(substr($fixture[0], 0, 10), $employeeId, $fixture[0], $fixture[1], $fixture[2])
        ), 'Offsite overtime fixture must be created');
    }

    test_assert_true(db_execute(
        $link,
        "INSERT INTO ADD_TIME (ADDDATE, SUIR, USERID, START_DT, STOP_DT, REASON,
            DESCRIPTION, SUPERVISORDESC, APPROVED, PAUSE_MODE)
         VALUES ('2026-07-21', -1, ?, '2026-07-21 09:00:00', '2026-07-21 09:30:00', -1, '', '', 0, 1)",
        'i', array($employeeId)
    ), 'Pause fixture must be created');

    $start = '2026-07-01 00:00:00';
    $stop = '2026-07-31 23:59:59';
    $details = db_fetch_all(query_work_overtime_details($link, $employeeId, $start, $stop, 9));
    test_assert_same(
        array('2026-07-25', '2026-07-21', '2026-07-19'),
        array_column($details, 'work_date'),
        'Only accepted weekend work and weekdays above the threshold must appear'
    );
    test_assert_same(4.0, (float)$details[0]['outside_hours'], 'Work crossing midnight must be split by day');
    test_assert_same(9.5, (float)$details[1]['total_hours'], 'Active pauses must still reduce worked time');
    test_assert_same(0.5, (float)$details[2]['total_hours'], 'Weekend overtime must count from the first minute');

    $summary = db_fetch_all(query_work_overtime_summary($link, $start, $stop, 9));
    test_assert_same(1, count($summary), 'Summary must contain the same employee as the detail list');
    test_assert_same(3, (int)$summary[0]['overtime_days'], 'Summary must count only qualifying days');
    test_assert_same(5.0, (float)$summary[0]['overtime_hours'], 'Weekend hours must not have a weekday threshold deducted');

    $clipped = db_fetch_all(query_work_overtime_details(
        $link, $employeeId, '2026-07-25 00:00:00', '2026-07-25 23:59:59', 9
    ));
    test_assert_same(1, count($clipped), 'A filtered day must include overlapping offsite intervals');
    test_assert_same(4.0, (float)$clipped[0]['total_hours'], 'The period must clip intervals at both ends');

    test_assert_true(db_execute(
        $link,
        "UPDATE ADD_TIME SET APPROVED = 1 WHERE USERID = ? AND START_DT = '2026-07-18 09:00:00'",
        'i', array($employeeId)
    ), 'Pending weekend work must be accepted');
    $accepted = db_fetch_all(query_work_overtime_details($link, $employeeId, $start, $stop, 9));
    test_assert_same(4, count($accepted), 'Accepting weekend work must make it appear immediately');
    $acceptedSummary = db_fetch_all(query_work_overtime_summary($link, $start, $stop, 9));
    test_assert_same(4, (int)$acceptedSummary[0]['overtime_days'], 'Summary must reflect the accepted weekend day');
    test_assert_same(7.0, (float)$acceptedSummary[0]['overtime_hours'], 'All accepted weekend hours must increase the summary');

    test_assert_true(db_execute(
        $link,
        "UPDATE ADD_TIME SET APPROVED = 101 WHERE USERID = ? AND START_DT = '2026-07-18 09:00:00'",
        'i', array($employeeId)
    ), 'Accepted weekend work must be removable');
    $removed = db_fetch_all(query_work_overtime_details($link, $employeeId, $start, $stop, 9));
    test_assert_same(3, count($removed), 'Deleting accepted work must remove its overtime hours');
    $removedSummary = db_fetch_all(query_work_overtime_summary($link, $start, $stop, 9));
    test_assert_same(5.0, (float)$removedSummary[0]['overtime_hours'], 'Deleted hours must disappear from the summary');
};
