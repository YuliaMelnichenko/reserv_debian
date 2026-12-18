<?php

require_once __DIR__ . '/../inc/report_renderer.php';

return function () {
    $usersInfo = array();
    $usersInfo[0] = array(156, 161);
    $usersInfo[1] = array('Первый сотрудник', 'Второй сотрудник');
    $usersInfo[3] = array('08:00:00', '09:30:00');
    $usersInfo[6] = array(15, 30);
    $usersInfo[7] = array(array('first stats'), array('second stats'));

    $first = get_report_user_context($usersInfo, 0);
    $second = get_report_user_context($usersInfo, 1);

    test_assert_same(156, $first['id'], 'The first report column must use the first employee ID');
    test_assert_same('08:00:00', $first['default_start_time'], 'The first employee must keep their own start time');
    test_assert_same(15, $first['allowed_delay'], 'The first employee must keep their own delay allowance');
    test_assert_same(161, $second['id'], 'The second report column must use the second employee ID');
    test_assert_same('09:30:00', $second['default_start_time'], 'The second employee must keep their own start time');
    test_assert_same(30, $second['allowed_delay'], 'The second employee must keep their own delay allowance');
    test_assert_same(null, get_report_user_context($usersInfo, 2), 'A missing report column must be skipped');

    unset($usersInfo[3], $usersInfo[6]);
    $fallback = get_report_user_context($usersInfo, 0);
    test_assert_same('NDF', $fallback['default_start_time'], 'A missing start time must keep the legacy fallback');
    test_assert_same(0, $fallback['allowed_delay'], 'A missing delay allowance must keep the legacy fallback');
    test_assert_same(
        array(array(), array()),
        get_report_body_row_contents(array(0 => array(), 1 => array(), 7 => array())),
        'A report without active employees must render safely'
    );

    $statistics = file_get_contents(__DIR__ . '/../inc/report_period_statistics.php');
    test_assert_true(
        strpos($statistics, '$unfinishedHistoricalDates') !== false
            && strpos($statistics, '$isCompletedVisit') !== false
            && strpos($statistics, '"ERROR"') !== false,
        'A historical unfinished workday must be excluded from calculations and retain its error state'
    );

    $presentation = file_get_contents(__DIR__ . '/../inc/report_day_presentation.php');
    test_assert_true(
        strpos($presentation, 'Ошибка учета') !== false,
        'The report must clearly display an unfinished historical workday as an accounting error'
    );

    $sessionBefore = $_SESSION ?? array();
    $_SESSION['ss_sessid'] = 'report-renderer-test';
    $_SESSION['ss_UserTimeZoneMins'] = 420;

    try {
        $unfinishedStats = array();
        foreach (array(
            0 => '2021-07-28', 1 => '2021-07-28 08:45:00',
            2 => '0000-00-00 00:00:00', 3 => 'NDF',
            5 => '2021-07-28 12:15:00', 6 => '0000-00-00 00:00:00',
            8 => 'NDF', 10 => 0, 15 => 'ERROR', 16 => 0, 17 => 0,
            18 => 0, 19 => 420, 20 => '00:00:00', 21 => 'NDF',
        ) as $key => $value) {
            $unfinishedStats[$key] = array($value);
        }

        $unfinishedHtml = get_cell_content_by_stat($unfinishedStats, 0, 165, 18, '09:00:00', 30);
        test_assert_true(
            strpos($unfinishedHtml, 'bgcolor="#FFDDDD"') !== false
                && strpos($unfinishedHtml, 'Ошибка учета') !== false
                && strpos($unfinishedHtml, '<img') === false
                && strpos($unfinishedHtml, '08:45:00') === false,
            'An unfinished day must show only its accounting-error label and colored background'
        );
        test_assert_true(
            substr_count($unfinishedHtml, 'Ошибка учета') === 1,
            'An unfinished day must have a single error label'
        );

        $unfinishedStats[6][0] = '2021-07-28 13:10:00';
        $unfinishedHtml = get_cell_content_by_stat($unfinishedStats, 0, 165, 18, '09:00:00', 30);
        test_assert_true(
            strpos($unfinishedHtml, '13:10:00') === false
                && strpos($unfinishedHtml, 'Ошибка учета') !== false
                && strpos($unfinishedHtml, 'report_body_head_day_first') !== false,
            'Completing lunch must keep the day marked as incomplete until departure is entered'
        );
        test_assert_same(
            array(0, 0, 0, 0, 0, 0),
            get_durations($unfinishedStats[1][0], $unfinishedStats[2][0],
                $unfinishedStats[5][0], $unfinishedStats[6][0], 'NDF', 'ERROR', 0),
            'Displaying historical marks must not restart time calculations'
        );

        $unfinishedStats[15][0] = 0;
        $unfinishedStats[2][0] = '2021-07-28 18:00:00';
        $completedHtml = get_cell_content_by_stat($unfinishedStats, 0, 165, 18, '09:00:00', 30);
        test_assert_true(
            strpos($completedHtml, 'Ошибка учета') === false
                && strpos($completedHtml, '08:20:00') !== false,
            'A completed day must keep its normal calculated total'
        );
    } finally {
        $_SESSION = $sessionBefore;
    }

    $summaryPresentation = file_get_contents(__DIR__ . '/../inc/report_summary_presentation.php');
    test_assert_true(
        strpos($summaryPresentation, 'report_summary_metric') !== false
            && strpos($summaryPresentation, 'Фактическая наработка за указанный интервал времени') !== false
            && strpos($summaryPresentation, 'Рабочее время вне офиса за указанный интервал времени') !== false
            && strpos($summaryPresentation, 'Штрафные санкции за опоздание') !== false,
        'The report summary must explain every time metric with a hover tooltip'
    );

    $reportStyles = file_get_contents(__DIR__ . '/../style/main.css');
    $reportPage = file_get_contents(__DIR__ . '/../views/my_report_page.php');
    $reportScript = file_get_contents(__DIR__ . '/../js/tory.js');
    test_assert_true(
        strpos($reportPage, 'report-page-layout') !== false
            && strpos($reportStyles, '.report-page-layout {') !== false
            && strpos($reportStyles, 'table-layout: fixed;') !== false
            && strpos($reportStyles, 'padding: 0 10px 10px 0;') !== false
            && strpos($reportScript, 'reportWindow.parentElement.getBoundingClientRect().width') !== false,
        'The report scroll area must fit inside the blue page content with right and bottom padding'
    );
    test_assert_true(
        strpos($reportScript, 'nonReportWidth + reportWidth') !== false
            && strpos($reportScript, 'Math.min(desiredWidth, viewportWidth)') !== false,
        'The blue report background must follow a narrow table without exceeding the viewport'
    );
    test_assert_true(
        strpos($reportStyles, 'width: max-content;') !== false
            && strpos($reportStyles, 'padding: 0 5px 2px 0;') !== false,
        'The report summary cell must grow with its content and retain edge padding'
    );
};
