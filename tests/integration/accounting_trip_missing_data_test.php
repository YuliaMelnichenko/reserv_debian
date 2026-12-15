<?php

require_once __DIR__ . '/../../inc/accounting_errors.php';

return function ($link) {
    list($periodStart, $periodStop) = accounting_errors_get_range();

    if ($periodStop < $periodStart) {
        return;
    }

    $tripStart = date('Y-m-d', strtotime('next friday', strtotime($periodStart . ' -1 day')));
    $tripStop = date('Y-m-d', strtotime($tripStart . ' +3 days'));

    if ($tripStop > $periodStop) {
        return;
    }

    $saturday = date('Y-m-d', strtotime($tripStart . ' +1 day'));
    $sunday = date('Y-m-d', strtotime($tripStart . ' +2 days'));
    integration_seed_employee($link, 301, 'Командировка');

    test_assert_same(
        true,
        db_execute(
            $link,
            'INSERT INTO staff_leaves (user_id, fio, start_date, stop_date, event) VALUES (?, ?, ?, ?, ?)',
            'issss',
            array(301, 'Командировка Тест', $tripStart, $tripStop, 'Командировка')
        ),
        'Business trip fixture must be created'
    );

    foreach (array($saturday, $sunday) as $weekendDate) {
        test_assert_same(
            true,
            db_execute(
                $link,
                'INSERT INTO business_trip_missing_data (USERID, TRIP_DATE, CREATED_DT) VALUES (?, ?, NOW())',
                'is',
                array(301, $weekendDate)
            ),
            'Legacy weekend reminder fixture must be created'
        );
    }
    test_assert_same(
        0,
        get_business_trip_missing_data_count($link, 301),
        'Legacy weekend reminders must be hidden before synchronization'
    );

    $missingCount = sync_business_trip_missing_data_for_user($link, 301);
    $expectedDates = array($tripStart, $tripStop);
    test_assert_same(
        count($expectedDates),
        $missingCount,
        'Only weekday business-trip days without offsite work must be flagged'
    );
    test_assert_same(
        count($expectedDates),
        get_business_trip_missing_data_count($link, 301),
        'Missing business-trip days must be visible to the employee'
    );
    $weekendRows = db_fetch_one(db_query(
        $link,
        'SELECT COUNT(*) AS CNT FROM business_trip_missing_data WHERE USERID = ? AND TRIP_DATE IN (?, ?)',
        'iss',
        array(301, $saturday, $sunday)
    ));
    test_assert_same(0, (int)$weekendRows['CNT'], 'Synchronization must remove legacy weekend reminders');

    test_assert_same(
        true,
        db_execute(
            $link,
            'INSERT INTO ADD_TIME (ADDDATE, SUIR, USERID, START_DT, STOP_DT, REASON, DESCRIPTION, SUPERVISORDESC, APPROVED, PAUSE_MODE)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'siississii',
            array(
                $tripStart,
                301,
                301,
                $tripStart . ' 09:00:00',
                $tripStop . ' 18:00:00',
                1,
                'Командировка',
                '',
                1,
                0,
            )
        ),
        'Approved offsite work fixture must be created'
    );

    sync_business_trip_missing_data_for_user($link, 301);
    test_assert_same(
        0,
        get_business_trip_missing_data_count($link, 301),
        'Completed offsite work must clear business-trip reminders'
    );
};
