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

    // Sweep interval endpoints so accepted work only credits time not already recorded in the office.
    $workIntervalsSql = "
        SELECT user_id, DATE(in_dt) AS work_date, in_dt AS range_start, out_dt AS range_stop,
            1 AS is_office
        FROM visiting WHERE $officeFilter
        UNION ALL
        SELECT a.USERID AS user_id, $workDateSql AS work_date,
            GREATEST(a.START_DT, $workDateSql) AS range_start,
            LEAST(a.STOP_DT, DATE_ADD($workDateSql, INTERVAL 1 DAY)) AS range_stop,
            0 AS is_office
        FROM ADD_TIME a
        JOIN ($numbersSql) n ON n.n <= DATEDIFF(DATE(a.STOP_DT), DATE(a.START_DT))
        WHERE $offsiteFilter
    ";
    $sql = "
        SELECT work.user_id, work.work_date,
            ROUND(GREATEST(0, work.office_seconds + work.outside_seconds
                - IFNULL(lunch.lunch_seconds, 0) - IFNULL(p.pause_hours, 0) * 3600) / 3600, 2) AS total_hours,
            ROUND(GREATEST(0, work.office_seconds - IFNULL(lunch.lunch_seconds, 0)) / 3600, 2) AS office_hours,
            ROUND(work.outside_seconds / 3600, 2) AS outside_hours,
            IFNULL(p.pause_hours, 0) AS pause_hours
        FROM (
            SELECT timeline.user_id, timeline.work_date,
                SUM(CASE WHEN timeline.office_count > 0
                    THEN TIMESTAMPDIFF(SECOND, timeline.event_point, timeline.next_point)
                    ELSE 0 END) AS office_seconds,
                SUM(CASE WHEN timeline.office_count = 0 AND timeline.outside_count > 0
                    THEN TIMESTAMPDIFF(SECOND, timeline.event_point, timeline.next_point)
                    ELSE 0 END) AS outside_seconds
            FROM (
                SELECT events.user_id, events.work_date, events.event_point,
                    LEAD(events.event_point) OVER (
                        PARTITION BY events.user_id, events.work_date ORDER BY events.event_point
                    ) AS next_point,
                    SUM(SUM(events.office_delta)) OVER (
                        PARTITION BY events.user_id, events.work_date ORDER BY events.event_point
                        ROWS UNBOUNDED PRECEDING
                    ) AS office_count,
                    SUM(SUM(events.outside_delta)) OVER (
                        PARTITION BY events.user_id, events.work_date ORDER BY events.event_point
                        ROWS UNBOUNDED PRECEDING
                    ) AS outside_count
                FROM (
                    SELECT intervals.user_id, intervals.work_date,
                        CASE WHEN endpoint.delta = 1 THEN intervals.range_start
                            ELSE intervals.range_stop END AS event_point,
                        CASE WHEN intervals.is_office = 1 THEN endpoint.delta ELSE 0 END AS office_delta,
                        CASE WHEN intervals.is_office = 0 THEN endpoint.delta ELSE 0 END AS outside_delta
                    FROM ($workIntervalsSql) intervals
                    CROSS JOIN (SELECT 1 AS delta UNION ALL SELECT -1 AS delta) endpoint
                    WHERE intervals.range_stop > intervals.range_start
                ) events
                GROUP BY events.user_id, events.work_date, events.event_point
            ) timeline
            WHERE timeline.next_point > timeline.event_point
            GROUP BY timeline.user_id, timeline.work_date
        ) work
        LEFT JOIN (
            SELECT user_id, DATE(in_dt) AS work_date,
                SUM(IF(
                    eat_start_dt IS NULL OR eat_stop_dt IS NULL
                    OR eat_start_dt = '0000-00-00 00:00:00'
                    OR eat_stop_dt = '0000-00-00 00:00:00'
                    OR eat_stop_dt <= eat_start_dt,
                    0, TIME_TO_SEC(TIMEDIFF(eat_stop_dt, eat_start_dt))
                )) AS lunch_seconds
            FROM visiting WHERE $officeFilter
            GROUP BY user_id, DATE(in_dt)
        ) lunch ON lunch.user_id = work.user_id AND lunch.work_date = work.work_date
        LEFT JOIN (
            SELECT a.USERID AS user_id, $workDateSql AS work_date,
                ROUND(SUM($durationSql) / 3600, 2) AS pause_hours
            FROM ADD_TIME a
            JOIN ($numbersSql) n ON n.n <= DATEDIFF(DATE(a.STOP_DT), DATE(a.START_DT))
            WHERE $pauseFilter
            GROUP BY a.USERID, $workDateSql
        ) p ON p.user_id = work.user_id AND p.work_date = work.work_date
    ";

    return array(
        $sql,
        $officeTypes . $rangeTypes . $officeTypes . $rangeTypes,
        array_merge($officeParams, $rangeParams, $officeParams, $rangeParams),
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
