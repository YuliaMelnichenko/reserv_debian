<?php

function is_time_defined($time)
{
    if (is_array($time)) {
        return count($time) > 0 ? 1 : 0;
    }

    if (!is_string($time) && !is_numeric($time)) {
        return 0;
    }

    $time = trim((string)$time);

    return !in_array($time, array('', 'NDF', '00:00:00', '0000-00-00 00:00:00'), true) ? 1 : 0;
}

function get_defined_time_range_duration($startTime, $stopTime)
{
    if (is_time_defined($startTime) === 0 || is_time_defined($stopTime) === 0) {
        return 0;
    }

    $startTimestamp = strtotime($startTime);
    $stopTimestamp = strtotime($stopTime);

    if ($startTimestamp === false || $stopTimestamp === false || $stopTimestamp <= $startTimestamp) {
        return 0;
    }

    return $stopTimestamp - $startTimestamp;
}

function add_time_entry_is_active($entry)
{
    if (!is_array($entry)) {
        return false;
    }

    $status = isset($entry[4]) ? (int)$entry[4] : 0;
    return !in_array($status, array(-1, 99, 100, 101), true);
}

function get_pause_time_duration_by_times($addTimeInfo)
{
    if (!is_array($addTimeInfo)) {
        return 0;
    }

    $duration = 0;

    foreach ($addTimeInfo as $entry) {
        if (
            is_array($entry)
            && isset($entry[7])
            && (int)$entry[7] === 1
            && add_time_entry_is_active($entry)
        ) {
            $startTime = $entry[0] ?? null;
            $stopTime = $entry[1] ?? null;
            $startTimestamp = is_time_defined($startTime) ? strtotime($startTime) : false;
            $stopTimestamp = is_time_defined($stopTime) ? strtotime($stopTime) : false;

            // A time pause cannot legitimately cross into another calendar day.
            if (
                $startTimestamp === false
                || $stopTimestamp === false
                || date('Y-m-d', $startTimestamp) !== date('Y-m-d', $stopTimestamp)
            ) {
                continue;
            }

            $duration += get_defined_time_range_duration($startTime, $stopTime);
        }
    }

    return $duration;
}

function get_work_time_duration_by_times_ex(
    $inTime,
    $outTime,
    $eatStartTime,
    $eatStopTime,
    $state,
    $currentDay,
    $currentDateTime = null
) {
    if ((string)$state === 'NDF') {
        return 0;
    }

    $state = (int)$state;

    if ($state === 0) {
        return get_defined_time_range_duration($inTime, $outTime);
    }

    if ((int)$currentDay !== 1) {
        return 0;
    }

    if ($currentDateTime === null) {
        $timeResult = get_current_datetime_in_timezone();
        $currentDateTime = $timeResult[1];
    }

    return get_defined_time_range_duration($inTime, $currentDateTime);
}

function get_eat_time_duration_by_times_ex(
    $eatStartTime,
    $eatStopTime,
    $state,
    $currentDay,
    $currentDateTime = null
) {
    if ((string)$state === 'NDF') {
        return 0;
    }

    $state = (int)$state;

    if ($state === 0 || $state === 4) {
        return get_defined_time_range_duration($eatStartTime, $eatStopTime);
    }

    if ($state !== 3 || (int)$currentDay !== 1) {
        return 0;
    }

    if ($currentDateTime === null) {
        $timeResult = get_current_datetime_in_timezone();
        $currentDateTime = $timeResult[1];
    }

    return get_defined_time_range_duration($eatStartTime, $currentDateTime);
}

function merge_work_time_ranges($ranges)
{
    $validRanges = array();

    foreach ($ranges as $range) {
        if (get_defined_time_range_duration($range[0] ?? null, $range[1] ?? null) > 0) {
            $validRanges[] = array(strtotime($range[0]), strtotime($range[1]));
        }
    }

    usort($validRanges, function ($first, $second) {
        return $first[0] <=> $second[0];
    });
    $merged = array();

    foreach ($validRanges as $range) {
        $lastIndex = count($merged) - 1;

        if ($lastIndex >= 0 && $range[0] <= $merged[$lastIndex][1]) {
            $merged[$lastIndex][1] = max($merged[$lastIndex][1], $range[1]);
        } else {
            $merged[] = $range;
        }
    }

    return $merged;
}

function get_unique_work_time_duration($ranges, $excludedRanges = array())
{
    $mergedRanges = merge_work_time_ranges($ranges);
    $mergedExclusions = merge_work_time_ranges($excludedRanges);
    $duration = 0;

    foreach ($mergedRanges as $range) {
        $duration += $range[1] - $range[0];

        foreach ($mergedExclusions as $excluded) {
            if ($excluded[0] >= $range[1]) {
                break;
            }

            $duration -= max(0, min($range[1], $excluded[1]) - max($range[0], $excluded[0]));
        }
    }

    return $duration;
}

function get_add_time_duration_by_times_ex($addTimeInfo, $officeRanges = array())
{
    if (!is_array($addTimeInfo)) {
        return 0;
    }

    $ranges = array();

    foreach ($addTimeInfo as $entry) {
        if (
            is_array($entry)
            && isset($entry[7])
            && (int)$entry[7] === 0
            && isset($entry[4])
            && (int)$entry[4] === 1
        ) {
            $ranges[] = array($entry[0] ?? null, $entry[1] ?? null);
        }
    }

    return get_unique_work_time_duration($ranges, $officeRanges);
}

function get_completed_visit_statistics(
    $inDateTime,
    $outDateTime,
    $eatStartDateTime,
    $eatStopDateTime,
    $defaultStartTime,
    $allowedDelayMinutes
) {
    $fullDuration = get_defined_time_range_duration($inDateTime, $outDateTime);

    if ($fullDuration <= 0) {
        return null;
    }

    $inTimestamp = strtotime($inDateTime);
    $date = date('Y-m-d', $inTimestamp);
    $defaultStartTimestamp = strtotime($date . ' ' . $defaultStartTime);
    $allowedStartTimestamp = $defaultStartTimestamp !== false
        ? $defaultStartTimestamp + ((int)$allowedDelayMinutes * 60)
        : false;
    $lunchDuration = get_defined_time_range_duration($eatStartDateTime, $eatStopDateTime);

    return array(
        'date' => $date,
        'full_duration' => $fullDuration,
        'lunch_duration' => $lunchDuration,
        'pure_duration' => max(0, $fullDuration - $lunchDuration),
        'delay_duration' => $allowedStartTimestamp !== false
            ? max(0, $inTimestamp - $allowedStartTimestamp)
            : 0,
    );
}

function get_durations(
    $inTime,
    $outTime,
    $eatStartTime,
    $eatStopTime,
    $addTimeInfo,
    $state,
    $currentDay,
    $currentDateTime = null,
    $defaultStartTime = null,
    $allowedDelay = null
) {
    if ((string)$state === 'ERROR') {
        return array(
            0 => 0,
            1 => 0,
            2 => 0,
            3 => 0,
            4 => 0,
            5 => 0,
        );
    }

    if ($defaultStartTime === null) {
        $defaultStartTime = $_SESSION['ss_defaultStartTime'] ?? '00:00:00';
    }
    if ($allowedDelay === null) {
        $allowedDelay = (int)($_SESSION['ss_allowedDelay'] ?? 0);
    }

    $workDuration = get_work_time_duration_by_times_ex(
        $inTime,
        $outTime,
        $eatStartTime,
        $eatStopTime,
        $state,
        $currentDay,
        $currentDateTime
    );
    $eatDuration = get_eat_time_duration_by_times_ex(
        $eatStartTime,
        $eatStopTime,
        $state,
        $currentDay,
        $currentDateTime
    );
    $officeRanges = $workDuration > 0
        ? array(array($inTime, date('Y-m-d H:i:s', strtotime($inTime) + $workDuration)))
        : array();
    $addTimeDuration = get_add_time_duration_by_times_ex($addTimeInfo, $officeRanges);
    $pauseDuration = get_pause_time_duration_by_times($addTimeInfo);
    $delayDescription = 0;
    $allowedStartTimestamp = strtotime($defaultStartTime) + ((int)$allowedDelay * 60);
    $inTimestamp = strtotime($inTime);

    if ($inTimestamp !== false && $inTimestamp > $allowedStartTimestamp) {
        $delayDescription = $inTimestamp . ' ** ' . $allowedStartTimestamp . '  ---   '
            . ($inTimestamp - $allowedStartTimestamp);
    }

    return array(
        0 => $workDuration,
        1 => $eatDuration,
        2 => $addTimeDuration,
        3 => max(0, $workDuration + $addTimeDuration - $eatDuration - $pauseDuration),
        4 => $delayDescription,
        5 => $pauseDuration,
    );
}
