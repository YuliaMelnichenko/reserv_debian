<?php
require_once __DIR__ . '/../inc/session.php';
require_once __DIR__ . '/../inc/access.php';
require_ajax_auth();
ajax_text_headers();

if (!isset($_SESSION['ss_id'])) {
  echo "Ошибка: пользователь не найден";
  exit;
}

if (!request_post_has('visit_id') || !request_post_has('add_stop_eat_time')) {
  echo "Ошибка: не переданы данные для изменения времени";
  exit;
}

$userID = (int)$_SESSION['ss_id'];
$visitID = request_post_int('visit_id');
$newStopEatTime = request_post_datetime('add_stop_eat_time');

if ($visitID <= 0) {
  echo "Ошибка: некорректная запись посещения";
  exit;
}

if ($newStopEatTime === null) {
  echo "Ошибка: некорректная дата прихода с обеда";
  exit;
}

include_once __DIR__ . "/../php_tori/connect.php";
include_once __DIR__ . "/../funcs.php";
require_once __DIR__ . '/../inc/workday_correction.php';

db_set_charset($link, "utf8");

$query = db_query($link, "
  SELECT ID, in_dt, eat_start_dt, eat_stop_dt, out_dt
  FROM visiting
  WHERE ID = ?
    AND user_id = ?
  LIMIT 1
", 'ii', array($visitID, $userID));

if (!$query) {
  ajax_database_error($link, __FILE__ . ':' . __LINE__);
  exit;
}

if (db_num_rows($query) == 0) {
  echo "Ошибка: запись посещения не найдена";
  exit;
}

$row = db_fetch_one($query);
$eatStartDT = $row["eat_start_dt"];
$eatStopDT = $row["eat_stop_dt"];

if ($eatStartDT == "0000-00-00 00:00:00" || strtotime($eatStartDT) === false) {
  echo "Ошибка: время ухода на обед не найдено";
  exit;
}

if ($eatStopDT != "0000-00-00 00:00:00" && $eatStopDT != "" && $eatStopDT !== null) {
  echo "Ошибка: время прихода с обеда уже заполнено";
  exit;
}

if (strtotime($newStopEatTime) <= strtotime($eatStartDT)) {
  echo "Ошибка: время прихода с обеда должно быть больше времени ухода на обед";
  exit;
}

$outDT = normalize_datetime_value($row['out_dt'] ?? null);
if ($outDT !== null && strtotime($newStopEatTime) >= strtotime($outDT)) {
  echo 'Ошибка: время прихода с обеда должно быть раньше времени ухода с работы';
  exit;
}

$currentStartDT = isset($_SESSION['ss_startDTStr'])
  ? $_SESSION['ss_startDTStr']
  : date('Y-m-d 00:00:00');

if (strtotime($newStopEatTime) >= strtotime($currentStartDT)) {
  echo "Ошибка: время прихода с обеда за предыдущий день не должно попадать в текущий рабочий период";
  exit;
}

$nextState = workday_correction_lunch_return_state($row);
$res = db_execute($link, "
  UPDATE visiting
  SET eat_stop_dt = ?,
      state = ?,
      changes = 1
  WHERE ID = ?
    AND user_id = ?
", 'siii', array($newStopEatTime, $nextState, $visitID, $userID));

if (!$res) {
  ajax_database_error($link, __FILE__ . ':' . __LINE__);
  exit;
}

$logText = "Ручное изменение времени прихода с обеда. visiting.ID=$visitID; eat_stop_dt=$newStopEatTime";

db_execute($link, "
  INSERT INTO logging_changes (USER_ID, DATE_CHANGE, CHANGES)
  VALUES (?, NOW(), ?)
", 'is', array($userID, $logText));

echo "2";
?>
