<?php

require_once __DIR__ . '/../inc/workday_correction.php';

return function () {
    $visit = array(
        'ID' => 77,
        'in_dt' => '2026-12-11 08:40:00',
        'eat_start_dt' => '2026-12-11 12:30:00',
        'eat_stop_dt' => '0000-00-00 00:00:00',
        'out_dt' => '0000-00-00 00:00:00',
        'state' => 3,
    );
    $periodStart = '2026-12-14 00:00:00';
    $lunchValues = workday_correction_form_values($visit, $periodStart, 'lunch');
    test_assert_same(4, workday_correction_lunch_return_state($visit), 'Lunch correction must keep an unfinished shift waiting for departure');
    test_assert_true(workday_correction_departure_error($visit, '2026-12-11 19:00:00') !== null, 'Departure must remain blocked while lunch return is missing');
    test_assert_same('2026-12-11T13:30:00', $lunchValues['value'], 'Lunch return must use the actual shift date, including before a weekend');
    test_assert_same('2026-12-11T12:30:01', $lunchValues['min'], 'Lunch return must follow the saved lunch start');

    $lunch = render_workday_correction_dialog($visit, $periodStart, 18, 'lunch');
    test_assert_true(
        strpos($lunch, 'Уход на обед') !== false && strpos($lunch, '>11.12.2026 12:30</dd>') !== false,
        'Lunch correction must show the saved lunch departure without seconds'
    );
    test_assert_true(
        strpos($lunch, 'id="change_visit_id" type="hidden" value="77"') !== false,
        'The dialog must retain the exact shift ID being displayed'
    );
    $visit['eat_stop_dt'] = '2026-12-11 13:20:00';
    $departure = render_workday_correction_dialog($visit, $periodStart, 18, 'departure');
    foreach (array('Приход на работу', 'Уход на обед', 'Приход с обеда', '>11.12.2026 08:40</dd>', '>11.12.2026 12:30</dd>', '>11.12.2026 13:20</dd>') as $mark) {
        test_assert_true(strpos($departure, $mark) !== false, 'Departure correction must show the saved mark: ' . $mark);
    }
    $departureValues = workday_correction_form_values($visit, $periodStart, 'departure');
    test_assert_true(
        strpos($departure, 'type="datetime-local"') < strpos($departure, 'class="workday-correction-marks"'),
        'Saved marks must follow the date and time input'
    );
    test_assert_same('2026-12-11T13:20:01', $departureValues['min'], 'Departure must follow the saved lunch return');
    test_assert_same(null, workday_correction_departure_error($visit, '2026-12-11 19:00:00'), 'A valid departure after lunch must remain available');
    test_assert_true(workday_correction_departure_error($visit, '2026-12-11 13:00:00') !== null, 'Departure before lunch return must be rejected');
    $visit['out_dt'] = '2026-12-11 18:00:00';
    test_assert_same(0, workday_correction_lunch_return_state($visit), 'Correcting lunch must not reopen an already departed shift');
    $visit['out_dt'] = '0000-00-00 00:00:00';

    $visit['eat_start_dt'] = '0000-00-00 00:00:00';
    $visit['eat_stop_dt'] = '0000-00-00 00:00:00';
    $noLunch = render_workday_correction_dialog($visit, $periodStart, 18, 'departure');
    test_assert_true(strpos($noLunch, 'Не отмечено') !== false, 'Missing marks must be described without zero dates');
    test_assert_true(strpos($noLunch, '0000-00-00') === false, 'Zero dates must not appear in the correction dialog');
    $missing = render_workday_correction_dialog(null, $periodStart, 18, 'lunch');
    test_assert_true(strpos($missing, 'Незакрытых предыдущих дней не найдено') !== false, 'A missing shift must display a clear empty state');
    test_assert_true(strpos($missing, 'Сохранить') === false, 'A missing shift must not offer a save action');
};
