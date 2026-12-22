<?php

require_once __DIR__ . '/../funcs.php';
require_once __DIR__ . '/../inc/report_work_locations.php';

return function () {
    $day = '2026-07-20';
    $start = $day . ' 09:00:00';
    $stop = $day . ' 18:00:00';
    $lunchStart = $day . ' 12:00:00';
    $lunchStop = $day . ' 13:00:00';
    $pause = array($day . ' 14:00:00', $day . ' 15:00:00', -1, '', 0, 0, 0, 1);
    $remote = array(array('start_dt' => $day . ' 14:30:00', 'stop_dt' => $stop));
    $mixed = get_report_work_location_durations($start, $stop, $lunchStart, $lunchStop, array($pause), 0, 0, $remote);
    test_assert_same(3.5 * 3600, (float)$mixed['remote'], 'Home interval must include its own break time, which is deducted separately');
    $totals = get_durations($start, $stop, $lunchStart, $lunchStop, array($pause), 0, 0);
    test_assert_same(7 * 3600, $totals[3], 'Location display must not add home hours to existing worked hours');
    $office = $totals[0] - $mixed['remote'];
    test_assert_same(5.5 * 3600, (float)$office, 'Office row must exclude every remote hour');
    test_assert_same($totals[3], $office + $mixed['remote'] + $mixed['trip'] + $mixed['offsite'] - $totals[1] - $totals[5], 'Displayed components must add up to the daily total');

    $homeAllDay = array(array('start_dt' => $day . ' 08:00:00', 'stop_dt' => $day . ' 20:00:00'));
    test_assert_same(9 * 3600, get_report_work_location_durations($start, $stop, $lunchStart, $lunchStop, array(), 0, 0, $homeAllDay)['remote'], 'Full remote day must occupy the whole shift; lunch is a separate deduction');
    $overlapping = array(
        array('start_dt' => $day . ' 10:00:00', 'stop_dt' => $day . ' 13:00:00'),
        array('start_dt' => $day . ' 11:00:00', 'stop_dt' => $day . ' 13:00:00'),
        array('start_dt' => $day . ' 15:00:00', 'stop_dt' => $stop),
    );
    test_assert_same(6 * 3600, get_report_work_location_durations($start, $stop, $lunchStart, $lunchStop, array(), 0, 0, $overlapping)['remote'], 'Multiple and duplicate remote periods must count only once');
    $open = array(array('start_dt' => $day . ' 11:00:00', 'stop_dt' => null));
    test_assert_same(3 * 3600, get_report_work_location_durations($start, 'NDF', 'NDF', 'NDF', array(), 2, 1, $open, $day . ' 14:00:00')['remote'], 'Current remote interval must stop at the current time');
    test_assert_same(7 * 3600, get_report_work_location_durations($start, $stop, 'NDF', 'NDF', array(), 0, 0, $open)['remote'], 'A closed shift must bound an unfinished remote marker');
    test_assert_same(0, get_report_work_location_durations($start, 'NDF', 'NDF', 'NDF', array(), 2, 0, $open)['remote'], 'Historical unfinished shift must not accumulate home hours');
    $old = array(array('start_dt' => '2021-07-20 09:00:00', 'stop_dt' => $stop));
    test_assert_same(0, get_report_work_location_durations($start, $stop, 'NDF', 'NDF', array(), 0, 0, $old)['remote'], 'A remote marker from an old day must not carry forward');
    $broken = array(array('start_dt' => $start, 'stop_dt' => '0000-00-00 00:00:00'));
    test_assert_same(0, get_report_work_location_durations($start, $stop, 'NDF', 'NDF', array(), 0, 0, $broken)['remote'], 'A damaged closed timestamp must not be treated as an open remote period');

    $trip = array($day . ' 09:00:00', $day . ' 17:00:00', 5, '', 1, 0, 0, 0);
    $tripOnly = get_report_work_location_durations('NDF', 'NDF', 'NDF', 'NDF', array($trip), 'NDF', 0, array());
    test_assert_same(array('remote' => 0, 'trip' => 8 * 3600, 'offsite' => 0), $tripOnly, 'Accepted trip must have its own hours instead of generic offsite hours');
    foreach (array(0, -1, 99, 100, 101) as $status) {
        $pending = $trip;
        $pending[4] = $status;
        test_assert_same(0, get_report_work_location_durations('NDF', 'NDF', 'NDF', 'NDF', array($pending), 'NDF', 0, array())['trip'], 'Unaccepted trip must not appear in worked hours');
    }
    $other = array($day . ' 16:00:00', $day . ' 19:00:00', 1, '', 1, 0, 0, 0);
    $combined = get_report_work_location_durations('NDF', 'NDF', 'NDF', 'NDF', array($trip, $other, $trip), 'NDF', 0, array());
    test_assert_same(8 * 3600, $combined['trip'], 'Duplicate trip records must not multiply hours');
    test_assert_same(2 * 3600, $combined['offsite'], 'Other offsite hours must exclude overlap with a trip');
    test_assert_same(get_add_time_duration_by_times_ex(array($trip, $other)), $combined['trip'] + $combined['offsite'], 'Location breakdown must preserve total accepted offsite credit');
    $officeAndTrip = get_report_work_location_durations($start, $stop, $lunchStart, $lunchStop, array($trip, $other), 0, 0, $homeAllDay);
    test_assert_same(0, $officeAndTrip['trip'], 'Trip work already covered by a registered shift must not be counted twice');
    test_assert_same(3600, $officeAndTrip['offsite'], 'Only offsite work after the registered shift adds credit');
    test_assert_same(array('remote' => 0, 'trip' => 0, 'offsite' => 0), get_report_work_location_durations($start, $stop, $lunchStart, $lunchStop, array($trip), 'ERROR', 0, $homeAllDay), 'Unfinished-day errors must not gain location hours');

    $sessionBefore = $_SESSION ?? array();
    $_SESSION['ss_sessid'] = 'work-location-report-test';
    $_SESSION['ss_UserTimeZoneMins'] = 420;
    $stats = array();
    foreach (array(0 => $day, 1 => $start, 2 => $stop, 3 => array($pause), 5 => $lunchStart, 6 => $lunchStop,
        8 => 'NDF', 10 => 0, 15 => 0, 16 => 0, 17 => 0, 18 => 0, 19 => 420, 20 => '00:00:00', 21 => 'NDF', 22 => $remote) as $key => $value) {
        $stats[$key] = array($value);
    }
    try {
        $html = get_cell_content_by_stat($stats, 0, 165, 18, '09:00:00', 30);
        test_assert_true(strpos($html, 'src="img/remoteWorkIcon2.png"') !== false && strpos($html, 'report-remote-work') !== false, 'Home work must use the existing house icon');
        test_assert_true(strpos($html, '03:30:00') !== false && strpos($html, '05:30:00') !== false, 'Home and office rows must contain disjoint parts of the shift');
        test_assert_true(strpos($html, 'report-remote-work') > strpos($html, 'report-office-work') && strpos($html, 'report-remote-work') < strpos($html, 'title="обеденное время"'), 'Home row must appear immediately below office time and above lunch');
        $stats[22][0] = $homeAllDay;
        $stats[3][0] = array();
        $homeHtml = get_cell_content_by_stat($stats, 0, 165, 18, '09:00:00', 30);
        test_assert_true(strpos($homeHtml, 'report-office-work') === false, 'A full home day must not render a zero office row');
        test_assert_true(strpos($homeHtml, 'report-remote-work') !== false && strpos($homeHtml, 'title="обеденное время"') !== false, 'Hiding zero office hours must preserve home time and the separate lunch deduction');
        test_assert_true(strpos($homeHtml, '09:00:00') !== false && strpos($homeHtml, '08:00:00') !== false, 'Full home shift minus lunch must retain the eight-hour daily total');
        foreach (array(1, 2, 5, 6) as $key) {
            $stats[$key][0] = 'NDF';
        }
        $stats[3][0] = array($trip);
        $stats[15][0] = 'NDF';
        $stats[22][0] = array();
        $html = get_cell_content_by_stat($stats, 0, 165, 18, '09:00:00', 30);
        test_assert_true(strpos($html, 'src="img/business_trip.png"') !== false && strpos($html, 'report-trip-work') !== false, 'Trip work must use the presence trip icon');
        test_assert_true(strpos($html, 'report-office-work') === false && strpos($html, 'title="обеденное время"') === false, 'Trip-only day must not display zero work or lunch rows');
        test_assert_true(strpos($html, '08:00:00') !== false, 'Trip-only day must retain accepted hours and the daily total');
        $other[0] = $day . ' 09:00:00';
        $other[1] = $day . ' 17:00:00';
        $stats[3][0] = array($other);
        $offsiteHtml = get_cell_content_by_stat($stats, 0, 165, 18, '09:00:00', 30);
        test_assert_true(strpos($offsiteHtml, 'report-office-work') === false, 'Zero office hours must also be hidden for other offsite work');
    } finally {
        $_SESSION = $sessionBefore;
    }
};
