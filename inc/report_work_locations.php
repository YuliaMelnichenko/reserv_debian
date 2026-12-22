<?php

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/date_range.php';
require_once __DIR__ . '/work_duration.php';

function query_report_remote_work_by_day($link, $userId, $startDate, $stopDate)
{
    $stopExclusive = date('Y-m-d', strtotime($stopDate . ' +1 day'));
    $result = db_query($link,
        'SELECT start_dt, stop_dt FROM remote_work
         WHERE user_id = ? AND start_dt >= ? AND start_dt < ?
         ORDER BY start_dt, id',
        'iss', array((int)$userId, $startDate . ' 00:00:00', $stopExclusive . ' 00:00:00')
    );
    if (!$result) {
        return false;
    }
    $days = array();
    foreach (db_fetch_all($result) as $row) {
        $days[substr($row['start_dt'], 0, 10)][] = $row;
    }
    return $days;
}

function get_report_work_location_durations(
    $inTime, $outTime, $eatStart, $eatStop, $addTimeInfo,
    $state, $currentDay, $remoteIntervals, $now = null
) {
    $empty = array('remote' => 0, 'trip' => 0, 'offsite' => 0);
    if ((string)$state === 'ERROR') {
        return $empty;
    }
    $workDuration = get_work_time_duration_by_times_ex($inTime, $outTime, $eatStart, $eatStop, $state, $currentDay, $now);
    $workEnd = $workDuration > 0 ? date('Y-m-d H:i:s', strtotime($inTime) + $workDuration) : null;
    $workRanges = $workEnd !== null ? array(array($inTime, $workEnd)) : array();
    $tripEntries = array();
    foreach (is_array($addTimeInfo) ? $addTimeInfo : array() as $entry) {
        if ((int)($entry[7] ?? -1) === 0 && (int)($entry[2] ?? 0) === 5) {
            $tripEntries[] = $entry;
        }
    }
    $offsiteTotal = get_add_time_duration_by_times_ex($addTimeInfo, $workRanges);
    // Overlapping trip and other offsite records belong to one category only.
    $trip = min($offsiteTotal, get_add_time_duration_by_times_ex($tripEntries, $workRanges));
    $durations = array('remote' => 0, 'trip' => $trip, 'offsite' => $offsiteTotal - $trip);
    if ($workEnd === null) {
        return $durations;
    }
    $day = substr($inTime, 0, 10);
    $dayEnd = strtotime($day . ' +1 day');
    $remoteRanges = array();
    foreach (is_array($remoteIntervals) ? $remoteIntervals : array() as $remote) {
        $start = normalize_datetime_value($remote['start_dt'] ?? null);
        $stop = normalize_datetime_value($remote['stop_dt'] ?? null);
        // A forgotten remote-work flag from another day must never carry forward.
        if ($start === null || substr($start, 0, 10) !== $day) {
            continue;
        }
        if (($remote['stop_dt'] ?? null) !== null && $stop === null) {
            continue;
        }
        $rangeStart = max(strtotime($start), strtotime($inTime));
        $rangeStop = min($stop !== null ? strtotime($stop) : strtotime($workEnd), strtotime($workEnd), $dayEnd);
        if ($rangeStop > $rangeStart) {
            $remoteRanges[] = array(date('Y-m-d H:i:s', $rangeStart), date('Y-m-d H:i:s', $rangeStop));
        }
    }
    // Office and home split the whole shift. Lunch and pauses are separate deductions.
    $durations['remote'] = get_unique_work_time_duration($remoteRanges);
    return $durations;
}
