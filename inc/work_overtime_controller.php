<?php

require_once __DIR__ . '/request.php';
require_once __DIR__ . '/overtime_repository.php';

function handle_work_overtime_request($link)
{
    $action = request_get_string('action');

    if ($action === 'load') {
        ajax_json_headers();

        try {
            $hours = normalizeOvertimeThreshold(request_get_string('hours'));
            list($qstart, $qend) = getOvertimePeriodBounds(
                request_get_string('period', 'quarter'),
                request_get_string('start'),
                request_get_string('end')
            );
            $res = query_work_overtime_summary($link, $qstart, $qend, $hours);

            if (!$res) {
                throw new Exception('Ошибка выполнения запроса: ' . db_error($link));
            }

            $rows = array();

            foreach (db_fetch_all($res) as $row) {
                $rows[] = array(
                    'id' => (int)$row['emp_id'],
                    'fio' => $row['fio'],
                    'overtime_count' => (int)$row['overtime_days'],
                    'overtime_hours' => (float)$row['overtime_hours'],
                );
            }

            ajax_json_response(array('status' => 'success', 'data' => $rows, 'quarter_start' => $qstart, 'quarter_end' => $qend));
        } catch (Throwable $e) {
            ajax_json_application_error('Overtime list at ' . __FILE__ . ':' . __LINE__, $e->getMessage());
        }
        exit;
    }

    if ($action === 'details' && request_get_has('id')) {
        ajax_json_headers();

        try {
            $empId = request_get_int('id');

            if ($empId <= 0) {
                throw new Exception('Некорректный ID сотрудника');
            }

            $hours = normalizeOvertimeThreshold(request_get_string('hours'));
            list($qstart, $qend) = getOvertimePeriodBounds(
                request_get_string('period', 'quarter'),
                request_get_string('start'),
                request_get_string('end')
            );
            $res = query_work_overtime_details($link, $empId, $qstart, $qend, $hours);

            if (!$res) {
                throw new Exception('Ошибка выполнения запроса: ' . db_error($link));
            }

            $rows = array();

            foreach (db_fetch_all($res) as $row) {
                $rows[] = array(
                    'date' => $row['work_date'],
                    'hours_total' => formatHours($row['total_hours']),
                    'office_hours' => formatHours($row['office_hours']),
                    'outside_hours' => formatHours($row['outside_hours']),
                    'pause_hours' => formatHours($row['pause_hours']),
                );
            }

            ajax_json_response(array(
                'status' => 'success', 'data' => $rows,
                'quarter_start' => $qstart, 'quarter_end' => $qend,
            ));
        } catch (Throwable $e) {
            ajax_json_application_error('Overtime details at ' . __FILE__ . ':' . __LINE__, $e->getMessage());
        }
        exit;
    }

    return false;
}
