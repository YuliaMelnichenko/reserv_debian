<?php

require_once __DIR__ . '/../inc/overtime.php';
require_once __DIR__ . '/../inc/overtime_repository.php';

return function () {
    test_assert_same(
        array('2026-07-01 00:00:00', '2026-07-20 23:59:59'),
        getPeriodBounds('quarter', '2026-07-20'),
        'The current quarter must begin on July 1'
    );
    test_assert_same(
        array('2026-07-20 00:00:00', '2026-07-20 23:59:59'),
        getPeriodBounds('week', '2026-07-20'),
        'A Monday weekly period must begin on the same day'
    );
    test_assert_same(
        array('2026-06-29 00:00:00', '2026-06-30 23:59:59'),
        getOvertimePeriodBounds('custom', '2026-06-29', '2026-06-30', '2026-07-20'),
        'A custom overtime period must preserve both dates'
    );

    test_assert_same(9.0, normalizeOvertimeThreshold(''), 'An empty threshold must use nine hours');
    test_assert_same(8.5, normalizeOvertimeThreshold('8.5'), 'A positive threshold must be preserved');
    test_assert_same(10.0, calculateOvertimeDayHours(8, 3, 1), 'Outside work must be added and pauses subtracted');
    test_assert_same(0.0, calculateOvertimeDayHours(1, 0, 2), 'A day duration must never become negative');
    test_assert_same('1 ч 30 мин', formatHours(1.5), 'Fractional hours must be formatted as hours and minutes');
    test_assert_same('—', formatHours(0), 'A zero duration must use the legacy empty marker');

    foreach (array(null, 721) as $employeeId) {
        list($sql, $types, $params) = build_overtime_daily_query(
            '2026-07-25 00:00:00', '2026-07-25 23:59:59', $employeeId
        );
        test_assert_same(count($params), substr_count($sql, '?'), 'Overtime SQL must bind every parameter');
        test_assert_same(count($params), strlen($types), 'Overtime parameter types must match their values');
        test_assert_same(
            '2026-07-26 00:00:00', $params[1],
            'An inclusive report end must become an exclusive midnight boundary for interval clipping'
        );
    }

    $repository = file_get_contents(__DIR__ . '/../inc/overtime_repository.php');
    test_assert_true(
        strpos($repository, 'AND DATE(a.START_DT) = DATE(a.STOP_DT)') !== false,
        'A pause spanning multiple days must not be included in overtime calculations'
    );

    $exceptionThrown = false;
    try {
        getOvertimePeriodBounds('custom', '2026-07-10', '2026-07-01');
    }
    catch (InvalidArgumentException $e) {
        $exceptionThrown = true;
    }
    test_assert_same(true, $exceptionThrown, 'A reversed custom period must be rejected');
};
