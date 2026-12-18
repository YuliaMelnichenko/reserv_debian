<?php
require_once __DIR__ . '/../inc/session.php';
require_once __DIR__ . '/../inc/access.php';
require_ajax_auth();
ajax_response_headers('text/html');

if (!isset($_SESSION['ss_id']) || !isset($_SESSION['ss_visiting_ID'])) {
  exit('');
}

include_once __DIR__ . "/../funcs.php";
include_once __DIR__ . "/../php_tori/connect.php";
require_once __DIR__ . "/../inc/workday_registration.php";

$userID = (int)$_SESSION['ss_id'];
$visitingID = (int)$_SESSION['ss_visiting_ID'];

db_set_charset($link, "utf8");

if ($visitingID <= 0) {
  exit('');
}

$userDayTransitionTime = isset($_SESSION['ss_dayTransitionTime'])
  ? $_SESSION['ss_dayTransitionTime']
  : "06:00:00";

$dtResult = get_current_datetime_in_timezone();
$currentDateTime = $dtResult[1];

$dateArr = datetimestr_to_day_start_stop_DT_ex_str_idx($currentDateTime, $userDayTransitionTime);

$startDTStr = $dateArr[0];
$stopDTStr = $dateArr[1];

$maxOpenShiftHours = 3;
$maxOpenShiftSeconds = $maxOpenShiftHours * 60 * 60;

$row = get_current_visit_row(
  $link,
  $userID,
  $visitingID,
  $startDTStr,
  $stopDTStr,
  $currentDateTime,
  $maxOpenShiftSeconds
);

if ($row === null) {
  $_SESSION['ss_state'] = 1;
  $_SESSION['ss_visiting_ID'] = 0;
  exit('');
}

$eatStart = $row['eat_start_dt'];
$eatStop = $row['eat_stop_dt'];
$state = (int)$row['state'];

if ($state != 3 || $eatStart == '0000-00-00 00:00:00' || strtotime($eatStart) === false) {
  $_SESSION['ss_state'] = $state;
  $_SESSION['ss_visiting_ID'] = (int)$row["ID"];
  exit('');
}

$eatStartTimestamp = strtotime($eatStart);
$currentTimestamp = strtotime($currentDateTime);

if ($currentTimestamp === false || $eatStartTimestamp === false || $currentTimestamp < $eatStartTimestamp) {
  exit('');
}

$duration = $currentTimestamp - $eatStartTimestamp;
$durationStr = format_time_d_hhmmss_pure($duration);
?>
<table bgcolor="#FFFFFF" id="lunchPauseFullScreen">
  <tr>
    <td align="center" valign="middle">
      <table class="add_time lunch-pause-dialog" border="0" bgcolor="#ddeeff">
        <tr>
          <td align="center" width="446">
            <div id="lunch_head_block">
              <div class="left_button" style="display: flex; align-items: center; margin-left: 2px">
                <button id ="lunch_time_back" title="возврат состояния регистрации времени до предыдущего" style="font-size: 100%; width:40px; height:20px; background-color:#f8d888; border:1px solid #888888;" onclick="rollback_state();"><img src="img/vector/rollbackState.png.svg"></button>
              </div>
              <h5 class="bigbig1 lunch-pause-title"><br>Сотрудник на обеде<br><br></h5>
            </div>
          </td>
        </tr>
        <tr>
          <td class="report_no_padding_no_border">
            <table class="no_padding_real" width="450">
              <tr>
                <td class="report_no_padding" valign="middle" align="left" width="200">
                  <h5 class="big">Время начала обеда:</h5>
                </td>
                <td class="report_no_padding" valign="middle" align="left">
                  <h5 class="big"><?= html_escape($eatStart) ?></h5>
                </td>
              </tr>
              <tr bgcolor="#ffffff">
                <td class="report_no_padding" valign="middle" align="left">
                  <h5 class="big">Длительность:</h5>
                </td>
                <td class="report_no_padding" valign="middle" align="left">
                  <h5 class="big" id="lunchDurationTimer"><?= html_escape($durationStr) ?></h5>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td class="report_no_padding" valign="middle" align="center">
            <br>
            <button
              style="margin:0; padding:0; font-size: 100%; width:390px; height:30px; background-color:#f8d888; border:1px solid #888888;"
              onclick="reg_eat_stop();">
              Возобновить учет времени
            </button>
            <br><br>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

<script type="text/javascript">
function set_pause_full_screen() {
  const el = document.getElementById('lunchPauseFullScreen');

  if (!el) {
    return;
  }

  el.style.position = 'fixed';
  el.style.top = '0';
  el.style.left = '0';
  el.style.width = window.innerWidth + 'px';
  el.style.height = window.innerHeight + 'px';
  el.style.zIndex = '9999';
  el.style.backgroundColor = 'rgba(255,255,255,0.96)';
}

function formatLunchDuration(totalSeconds) {
  totalSeconds = Math.max(0, parseInt(totalSeconds, 10) || 0);

  const hours = Math.floor(totalSeconds / 3600);
  const minutes = Math.floor((totalSeconds % 3600) / 60);
  const seconds = totalSeconds % 60;

  return String(hours).padStart(2, '0') + ':' +
    String(minutes).padStart(2, '0') + ':' +
    String(seconds).padStart(2, '0');
}

function startLunchDurationTimer(startTimestampMs, serverNowTimestampMs) {
  const timerEl = document.getElementById('lunchDurationTimer');

  if (!timerEl || !startTimestampMs || !serverNowTimestampMs) {
    return;
  }

  const browserStartedAtMs = Date.now();

  function updateLunchTimer() {
    const browserElapsedMs = Date.now() - browserStartedAtMs;
    const currentServerTimeMs = serverNowTimestampMs + browserElapsedMs;
    const durationSeconds = Math.floor((currentServerTimeMs - startTimestampMs) / 1000);

    timerEl.textContent = formatLunchDuration(durationSeconds);
  }

  updateLunchTimer();
  setInterval(updateLunchTimer, 1000);
}

set_pause_full_screen();
window.onresize = set_pause_full_screen;

startLunchDurationTimer(
  <?= (int)($eatStartTimestamp * 1000) ?>,
  <?= (int)($currentTimestamp * 1000) ?>
);
</script>
