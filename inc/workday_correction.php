<?php

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/date_range.php';
require_once __DIR__ . '/output.php';

function query_workday_correction_visit($link, $userId, $periodStart, $mode, $visitId = 0)
{
    $sql = "SELECT ID, in_dt, eat_start_dt, eat_stop_dt, out_dt, state
        FROM visiting WHERE user_id = ? AND in_dt < ? AND in_dt <> '0000-00-00 00:00:00'";
    $params = array((int)$userId, (string)$periodStart);
    $types = 'is';

    if ($mode === 'lunch') {
        $sql .= " AND eat_start_dt IS NOT NULL AND eat_start_dt <> '0000-00-00 00:00:00'
            AND (eat_stop_dt IS NULL OR eat_stop_dt = '0000-00-00 00:00:00')";
    } else {
        $sql .= ' AND state <> 0';
    }

    if ((int)$visitId > 0) {
        $sql .= ' AND ID = ?';
        $params[] = (int)$visitId;
        $types .= 'i';
    }

    return db_query($link, $sql . ' ORDER BY in_dt DESC, ID DESC LIMIT 1', $types, $params);
}

function workday_correction_form_values($visit, $periodStart, $mode)
{
    $arrival = strtotime($visit['in_dt']);
    $minimum = $mode === 'lunch' ? strtotime($visit['eat_start_dt']) : $arrival;
    $lunchReturn = normalize_datetime_value($visit['eat_stop_dt'] ?? null);

    if ($mode !== 'lunch' && $lunchReturn !== null) {
        $minimum = max($minimum, strtotime($lunchReturn));
    }

    $minimum++;
    $maximum = strtotime($periodStart) - 1;

    if ($mode === 'lunch' && normalize_datetime_value($visit['out_dt'] ?? null) !== null) {
        $maximum = min($maximum, strtotime($visit['out_dt']) - 1);
    }

    $default = $mode === 'lunch'
        ? strtotime($visit['eat_start_dt'] . ' +1 hour')
        : strtotime(date('Y-m-d', $arrival) . ' 19:00:00');
    $default = max($minimum, min($default, $maximum));

    return array(
        'min' => date('Y-m-d\TH:i:s', $minimum),
        'max' => date('Y-m-d\TH:i:s', $maximum),
        'value' => date('Y-m-d\TH:i:s', $default),
    );
}

function workday_correction_lunch_return_state($visit)
{
    $out = normalize_datetime_value($visit['out_dt'] ?? null);
    $arrival = normalize_datetime_value($visit['in_dt'] ?? null);
    return $out !== null && $arrival !== null && strtotime($out) > strtotime($arrival) ? 0 : 4;
}

function workday_correction_departure_error($visit, $departure)
{
    $lunchStart = normalize_datetime_value($visit['eat_start_dt'] ?? null);
    $lunchStop = normalize_datetime_value($visit['eat_stop_dt'] ?? null);

    if ($lunchStart !== null && $lunchStop === null) {
        return 'Сначала укажите время прихода с обеда';
    }

    if ($lunchStop !== null && strtotime($departure) <= strtotime($lunchStop)) {
        return 'Время ухода должно быть позже времени прихода с обеда';
    }

    return null;
}

function render_workday_correction_dialog($visit, $periodStart, $userId, $mode)
{
    $heading = $mode === 'lunch'
        ? 'Введите дату и время прихода с обеда.'
        : 'Введите дату и время ухода!';
    $html = '<div class="reg_out_time workday-correction-dialog"><div class="reg_out_time_head">'
        . '<div class="reg_out_time_text"><h5 class="big">' . $heading . '</h5></div>'
        . '<div class="reg_out_time_close"><img onclick="close_out_time();" src="img/vector/closeSmall.png.svg" alt="Закрыть"></div></div>';

    if (!is_array($visit)) {
        return $html . '<div class="reg_out_time_body"><h5 class="middle">Незакрытых предыдущих дней не найдено</h5></div>'
            . '<div class="reg_out_time_footer"><button class="reg_out_time_button_close" onclick="close_out_time();">Закрыть</button></div></div>';
    }

    $values = workday_correction_form_values($visit, $periodStart, $mode);
    $fieldId = $mode === 'lunch' ? 'add_stop_eat_time' : 'add_stop_time';
    $html .= '<div class="reg_out_time_body workday-correction-body">'
        . '<div class="workday-correction-input"><input id="change_visit_id" type="hidden" value="' . (int)$visit['ID'] . '">'
        . '<input id="' . $fieldId . '" type="datetime-local" step="1" aria-label="' . $heading . '"'
        . ' value="' . html_escape($values['value']) . '" min="' . html_escape($values['min']) . '" max="' . html_escape($values['max']) . '"></div>'
        . '<dl class="workday-correction-marks">';
    $marks = $mode === 'lunch'
        ? array('Уход на обед' => 'eat_start_dt')
        : array('Приход на работу' => 'in_dt', 'Уход на обед' => 'eat_start_dt', 'Приход с обеда' => 'eat_stop_dt');

    foreach ($marks as $label => $column) {
        $value = normalize_datetime_value($visit[$column] ?? null);
        $html .= '<dt>' . html_escape($label) . '</dt><dd>'
            . ($value !== null ? html_escape(date('d.m.Y H:i', strtotime($value))) : 'Не отмечено') . '</dd>';
    }

    return $html . '</dl></div><div class="reg_out_time_footer">'
        . '<button class="reg_out_time_button_save" onclick="save_changes_time(' . (int)$userId . ');">Сохранить</button>'
        . '<button class="reg_out_time_button_close" onclick="close_out_time();">Отмена</button></div></div>';
}
