<?php

require_once __DIR__ . '/../inc/work_duration.php';

return function () {
    test_assert_same(0, is_time_defined('00:00:00'), 'A zero time must be undefined');
    test_assert_same(0, is_time_defined('0000-00-00 00:00:00'), 'A zero datetime must be undefined');
    test_assert_same(1, is_time_defined('2026-07-20 09:00:00'), 'A real datetime must be defined');

    test_assert_same(
        24 * 3600,
        get_defined_time_range_duration('2026-06-29 11:00:00', '2026-06-30 11:00:00'),
        'A range crossing midnight must retain all hours'
    );
    test_assert_same(
        0,
        get_defined_time_range_duration('2026-06-30 11:00:00', '2026-06-29 11:00:00'),
        'A reversed range must not produce a negative duration'
    );
    test_assert_same(
        0,
        get_defined_time_range_duration('0000-00-00 00:00:00', '2026-06-29 11:00:00'),
        'A damaged range must not produce hundreds of hours'
    );

    test_assert_same(
        9 * 3600,
        get_work_time_duration_by_times_ex(
            '2026-07-20 09:00:00',
            '2026-07-20 18:00:00',
            '2026-07-20 13:00:00',
            '2026-07-20 14:00:00',
            0,
            0
        ),
        'A closed workday must use its recorded bounds'
    );
    test_assert_same(
        3 * 3600,
        get_work_time_duration_by_times_ex(
            '2026-07-20 09:00:00',
            '0000-00-00 00:00:00',
            '0000-00-00 00:00:00',
            '0000-00-00 00:00:00',
            2,
            1,
            '2026-07-20 12:00:00'
        ),
        'An open current workday must use the supplied current time'
    );
    test_assert_same(
        3600,
        get_eat_time_duration_by_times_ex(
            '2026-07-20 13:00:00',
            '2026-07-20 14:00:00',
            4,
            1
        ),
        'A completed lunch must use its recorded bounds'
    );

    $addTimeInfo = array(
        array('2026-07-20 07:00:00', '2026-07-20 09:00:00', 1, '', 1, 0, 7200, 0),
        array('2026-07-20 18:00:00', '2026-07-20 19:00:00', 1, '', -1, 0, 3600, 0),
        array('2026-07-20 09:00:00', '2026-07-20 10:00:00', 1, '', 0, 0, 3600, 0),
        array('2026-07-20 11:00:00', '2026-07-20 11:30:00', 1, '', 0, 0, 1800, 1),
        array('0000-00-00 00:00:00', '0000-00-00 00:00:00', 1, '', 0, 0, 0, 1),
    );

    test_assert_same(7200, get_add_time_duration_by_times_ex($addTimeInfo), 'Only approved offsite work must be added');
    test_assert_same(
        0,
        get_add_time_duration_by_times_ex(array(
            array('2026-07-20 09:00:00', '2026-07-20 10:00:00', 1, '', 0, 0, 3600, 0),
            array('2026-07-20 10:00:00', '2026-07-20 11:00:00', 1, '', 101, 0, 3600, 0),
        )),
        'Pending and deleted offsite work must not increase worked hours'
    );
    test_assert_same(1800, get_pause_time_duration_by_times($addTimeInfo), 'Only valid active pauses must be subtracted');
    test_assert_same(
        0,
        get_pause_time_duration_by_times(array(
            array('2026-07-15 15:00:00', '2026-07-29 14:00:00', -1, '', 0, 0, 0, 1),
        )),
        'A damaged pause spanning multiple days must not affect daily report totals'
    );

    $visitStat = get_completed_visit_statistics(
        '2026-07-20 09:45:00',
        '2026-07-20 18:00:00',
        '2026-07-20 13:00:00',
        '2026-07-20 14:00:00',
        '09:00:00',
        30
    );
    test_assert_same('2026-07-20', $visitStat['date'], 'Completed visit statistics must preserve the visit date');
    test_assert_same(29700, $visitStat['full_duration'], 'Completed visit statistics must use DATETIME bounds');
    test_assert_same(3600, $visitStat['lunch_duration'], 'Completed visit statistics must include lunch');
    test_assert_same(26100, $visitStat['pure_duration'], 'Completed visit statistics must subtract lunch');
    test_assert_same(900, $visitStat['delay_duration'], 'Allowed delay must be calculated on the visit date');
    test_assert_same(
        null,
        get_completed_visit_statistics(
            '2026-07-20 09:00:00',
            '0000-00-00 00:00:00',
            '0000-00-00 00:00:00',
            '0000-00-00 00:00:00',
            '09:00:00',
            30
        ),
        'A damaged completed visit must not affect statistics'
    );

    $durations = get_durations(
        '2026-07-20 09:00:00',
        '2026-07-20 18:00:00',
        '2026-07-20 13:00:00',
        '2026-07-20 14:00:00',
        $addTimeInfo,
        0,
        0,
        '2026-07-20 18:00:00',
        '09:00:00',
        30
    );

    test_assert_same(9 * 3600, $durations[0], 'The total work interval must be preserved');
    test_assert_same(3600, $durations[1], 'Lunch must be reported separately');
    test_assert_same(7200, $durations[2], 'Offsite work must be reported separately');
    test_assert_same(1800, $durations[5], 'Pauses must be reported separately');
    test_assert_same(34200, $durations[3], 'The net duration must combine work, lunch, offsite work and pauses');

    $pendingDurations = get_durations(
        'NDF', 'NDF', 'NDF', 'NDF',
        array(array('2026-07-20 09:00:00', '2026-07-20 10:00:00', 1, '', 0, 0, 3600, 0)),
        0, 0, '2026-07-20 18:00:00', '09:00:00', 30
    );
    test_assert_same(0, $pendingDurations[2], 'Pending offsite work must not appear in the daily offsite total');
    test_assert_same(0, $pendingDurations[3], 'Pending offsite work must not appear in worked hours');

    $offsiteCases = array(
        array(array(array('17:00:00', '20:00:00', 0)), 8, 0),
        array(array(array('17:00:00', '20:00:00', 1)), 10, 2),
        array(array(array('19:00:00', '21:00:00', 1)), 10, 2),
        array(array(array('10:00:00', '11:00:00', 1)), 8, 0),
        array(array(array('17:00:00', '20:00:00', -1)), 8, 0),
        array(array(array('17:00:00', '20:00:00', 101)), 8, 0),
        array(array(
            array('17:00:00', '20:00:00', 1),
            array('17:00:00', '20:00:00', 1),
            array('19:00:00', '21:00:00', 1),
        ), 11, 3),
        array(array(
            array('07:00:00', '09:00:00', 1),
            array('18:00:00', '20:00:00', 1),
        ), 12, 4),
    );

    foreach ($offsiteCases as $caseIndex => $case) {
        $entries = array();
        foreach ($case[0] as $entry) {
            $entries[] = array('2026-07-20 ' . $entry[0], '2026-07-20 ' . $entry[1], 1, '', $entry[2], 0, 0, 0);
        }
        $caseDurations = get_durations(
            '2026-07-20 09:00:00', '2026-07-20 18:00:00',
            '2026-07-20 13:00:00', '2026-07-20 14:00:00', $entries, 0, 0
        );
        test_assert_same($case[1] * 3600, $caseDurations[3], 'Worked time must add only unique accepted intervals, case ' . $caseIndex);
        test_assert_same($case[2] * 3600, $caseDurations[2], 'Offsite credit must exclude hours already recorded in the office, case ' . $caseIndex);
    }

    test_assert_same(
        7200,
        get_add_time_duration_by_times_ex(array(
            array('2026-07-20 23:00:00', '2026-07-21 01:00:00', 1, '', 1, 0, 0, 0),
            array('2026-07-20 23:30:00', '2026-07-21 00:30:00', 1, '', 1, 0, 0, 0),
        )),
        'Overlapping offsite records crossing midnight must be counted only once'
    );
    test_assert_same(
        7200,
        get_unique_work_time_duration(
            array(array('2026-07-20 08:00:00', '2026-07-20 20:00:00')),
            array(
                array('2026-07-20 09:00:00', '2026-07-20 18:00:00'),
                array('2026-07-20 17:00:00', '2026-07-20 19:00:00'),
            )
        ),
        'Overlapping office exclusions must not be subtracted twice'
    );

    test_assert_same(
        array(0, 0, 0, 0, 0, 0),
        get_durations(
            '2026-07-20 09:00:00',
            '0000-00-00 00:00:00',
            '2026-07-20 13:00:00',
            '0000-00-00 00:00:00',
            $addTimeInfo,
            'ERROR',
            0,
            '2026-07-21 10:00:00'
        ),
        'An unfinished historical workday must not affect any duration calculation'
    );
};
