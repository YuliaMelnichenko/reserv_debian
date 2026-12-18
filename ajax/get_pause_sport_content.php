<?php
require_once __DIR__ . '/../inc/session.php';
require_once __DIR__ . '/../inc/access.php';
require_ajax_auth();
ajax_text_headers();

$userID = (int)$_SESSION['ss_id'];

include_once __DIR__ . "/../funcs.php";

echo "<div id=\"add_sport_pause\">";
  echo "<div id =\"close_window_sport_pause\">";
    echo "<img onclick=\"close_sport_pause();\" src=\"img/vector/closeSmall.png.svg\" style=\"cursor:pointer\">";
  echo "</div>";
  echo "<div>";
    echo "<h5 valign=\"middle\" align=\"left\" class=\"big\">Причина приостановки</h5>";
  echo "</div>";
  echo "<div>";
    echo "<select bgcolor=\"#888888\" style=\"width:260px; border:1px solid #888888;\" >";
      echo "<option>Тренажерный зал</option>";
    echo "</select>"; 
  echo "</div>";
  echo "<div>";
    echo "<h5 valign=\"middle\" align=\"left\" class=\"big\"><br>Комментарий</h5>";
  echo "</div>";
  echo "<div>";
    echo "<textarea id=\"pause_desk\" style=\"width:254px; resize: none;\" cols=\"43\" rows=\"3\">Посещение тренажерного зала</textarea>";
  echo "</div>";
  echo "<div>";
  echo "<br><button id=\"sport_pause_btn\" onclick=\"set_pause_sport_state();\">Приостановка учета времени</button>";
  echo "</div>";
echo "</div>";
?>
