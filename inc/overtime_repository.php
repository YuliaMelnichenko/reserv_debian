<?php

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/overtime.php';

function build_overtime_daily_query($startDateTime, $stopDateTime, $employeeId = null)
{
    list($numbersSql, $workDateSql, $rangeSql, $durationSql) = overtimeAddTimeSqlParts();
    $stopExclusive = date('Y-m-d H:i:s', strtotime($stopDateTime . ' +1 second'));
    $officeParams = array($startDateTime, $stopExclusive);
    $rangeParams = array($stopExclusive, $startDateTime, $startDateTime, $stopDateTime);
    $officeTypes = 'ss';
    $rangeTypes = 'ssss';
    $officeFilter = "in_dt >= ? AND in_dt < ?
        AND state = 0
        AND in_dt <> '0000-00-00 00:00:00'
        AND out_dt <> '0000-00-00 00:00:00'
        AND out_dt > in_dt";

    if ($employeeId !== null) {
        $officeFilter .= ' AND user_id = ?';
        $rangeSql .= ' AND a.USERID = ?';
        $officeParams[] = (int)$employeeId;
        $rangeParams[] = (int)$employeeId;
        $officeTypes .= 'i';
        $rangeTypes .= 'i';
    }

    $offsiteFilter = "$rangeSql AND a.REASON IN (1, 2, 3, 4, 5)
        AND a.PAUSE_MODE = 0 AND a.APPROVED = 1";
    $pauseFilter = "$rangeSql AND a.REASON = -1 AND a.PAUSE_MODE = 1
        AND COALESCE(a.APPROVED, 0) NOT IN (-1, 99, 100, 101)
        AND DATE(a.START_DT) = DATE(a.STOP_DT)";
    $sql = "
        SELECT d.user_id, d.work_date,
            GREATEST(0, IFNULL(v.office_hours, 0) + IFNULL(a.outside_hours, 0)
                - IFNULL(p.pause_hours, 0)) AS total_hours,
            IFNULL(v.office_hours, 0) AS office_hours,
            IFNULL(a.outside_hours, 0) AS outside_hours,
            IFNULL(p.pause_hours, 0) AS pause_hours
        FROM (
            SELECT user_id, DATE(in_dt) AS work_date
            FROM visiting WHERE $officeFilter
            GROUP BY user_id, DATE(in_dt)
            UNION
            SELECT a.USERID AS user_id, $workDateSql AS work_date
            FROM ADD_TIME a
            JOIN ($numbersSql) n ON n.n <= DATEDIFF(DATE(a.STOP_DT), DATE(a.START_DT))
            WHERE $offsiteFilter
            GROUP BY a.USERID, $workDateSql
        ) d
        LEFT JOIN (
            SELECT user_id, DATE(in_dt) AS work_date,
                ROUND(SUM(TIME_TO_SEC(TIMEDIFF(out_dt, in_dt)) - IF(
                    eat_start_dt IS NULL OR eat_stop_dt IS NULL
                    OR eat_start_dt = '0000-00-00 00:00:00'
                    OR eat_stop_dt = '0000-00-00 00:00:00'
                    OR eat_stop_dt <= eat_start_dt,
                    0, TIME_TO_SEC(TIMEDIFF(eat_stop_dt, eat_start_dt))
                )) / 3600, 2) AS office_hours
            FROM visiting WHERE $officeFilter
            GROUP BY user_id, DATE(in_dt)
        ) v ON v.user_id = d.user_id AND v.work_date = d.work_date
        LEFT JOIN (
            SELECT a.USERID AS user_id, $workDateSql AS work_date,
                ROUND(SUM($durationSql) / 3600, 2) AS outside_hours
            FROM ADD_TIME a
            JOIN ($numbersSql) n ON n.n <= DATEDIFF(DATE(a.STOP_DT), DATE(a.START_DT))
            WHERE $offsiteFilter
            GROUP BY a.USERID, $workDateSql
        ) a ON a.user_id = d.user_id AND a.work_date = d.work_date
        LEFT JOIN (
            SELECT a.USERID AS user_id, $workDateSql AS work_date,
                ROUND(SUM($durationSql) / 3600, 2) AS pause_hours
            FROM ADD_TIME a
            JOIN ($numbersSql) n ON n.n <= DATEDIFF(DATE(a.STOP_DT), DATE(a.START_DT))
            WHERE $pauseFilter
            GROUP BY a.USERID, $workDateSql
        ) p ON p.user_id = d.user_id AND p.work_date = d.work_date
    ";

    return array(
        $sql,
        $officeTypes . $rangeTypes . $officeTypes . $rangeTypes . $rangeTypes,
        array_merge($officeParams, $rangeParams, $officeParams, $rangeParams, $rangeParams),
    );
}

function query_work_overtime_summary($link, $startDateTime, $stopDateTime, $hours)
{
    list($dailySql, $types, $params) = build_overtime_daily_query($startDateTime, $stopDateTime);

    return db_query($link, "
        SELECT e.ID AS emp_id, CONCAT_WS(' ', e.surname, e.firstname, e.lastname) AS fio,
            COUNT(*) AS overtime_days,
            ROUND(SUM(CASE WHEN WEEKDAY(t.work_date) >= 5 THEN t.total_hours
                ELSE t.total_hours - ? END), 2) AS overtime_hours
        FROM ($dailySql) t
        INNER JOIN employees e ON e.ID = t.user_id
        WHERE t.total_hours > 0 AND (WEEKDAY(t.work_date) >= 5 OR t.total_hours >= ?)
        GROUP BY e.ID, e.surname, e.firstname, e.lastname
        ORDER BY overtime_days DESC, fio ASC
    ", 'd' . $types . 'd', array_merge(array((float)$hours), $params, array((float)$hours)));
}

function query_work_overtime_details($link, $employeeId, $startDateTime, $stopDateTime, $hours)
{
    list($dailySql, $types, $params) = build_overtime_daily_query($startDateTime, $stopDateTime, $employeeId);

    return db_query($link, "
        SELECT t.work_date, t.total_hours, t.office_hours, t.outside_hours, t.pause_hours
        FROM ($dailySql) t
        WHERE t.total_hours > 0 AND (WEEKDAY(t.work_date) >= 5 OR t.total_hours >= ?)
        ORDER BY t.work_date DESC
    ", $types . 'd', array_merge($params, array((float)$hours)));
}
