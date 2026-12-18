<?php
require_once __DIR__ . '/../inc/session.php';
require_once __DIR__ . '/../inc/access.php';
require_ajax_auth();
ajax_text_headers();

include_once __DIR__ . "/../funcs.php";
include_once __DIR__ . "/../php_tori/connect.php";
require_once __DIR__ . "/../inc/add_time_journal.php";
require_once __DIR__ . "/../inc/journal_period.php";

$_SESSION['add_time_page_mode'] = 2;

$userID = request_post_int('user');

if ( $userID == -1 )
{
  $userID = isset($_SESSION['add_time_page_user_id'])
    ? (int) $_SESSION['add_time_page_user_id']
    : 0;
}

if ($userID <= 0) {
  deny_ajax_access(400, 'INVALID_USER');
}

require_ajax_self_or_superuser($userID);
$_SESSION['add_time_page_user_id'] = $userID;

$currentDateTime = get_current_datetime_in_timezone_str(1, 0);
$selectedPeriod = get_journal_period_from_session('add_time_notification_period', $currentDateTime, 6);
$journal = get_add_time_journal_context(
  $link, $userID, $currentDateTime, true, $selectedPeriod['start_date'], $selectedPeriod['stop_date']
);

if ($journal === false) {
  ajax_database_error($link, __FILE__ . ':' . __LINE__);
  exit;
}

if ($journal === null) {
  deny_ajax_access(404, 'USER_NOT_FOUND');
}

$userName = $journal['user_name'];
$addTimeInfo = $journal['entries'];
$periodLabel = format_period_label(
  $journal['period_start_date'],
  $journal['period_stop_date']
);

echo "<table id=\"add_time_approvement_table\" border=0>";
  echo "<tr>";
    echo "<td class=\"nopadding_s\">";
      echo "<table border=0>";
        echo "<tr>";
          echo "<td valign=\"middle\" width=1014 align=\"left\"><h5 class=\"bigbig17\">" . html_escape($userName) . "</h5><h5 class=\"big\">Период " . html_escape($periodLabel) . "</h5></td>";
          echo "<td width=10 valign=\"middle\" align=\"right\">";
            echo "<button class=\"journal-back-button\" title=\"Назад\" onclick=\"add_time_go_back();\"><h5>Назад</h5></button>";
          echo "</td>";
        echo "</tr>";
      echo "</table>";
    echo "</td>";
  echo "</tr>";
  echo "<tr>";
    echo "<td class=\"nopadding\" valign=\"middle\" align=\"left\">";

      echo "<div class=\"notification-table-scroll\">";
      echo "<table border=1>";
      echo "<tr bgcolor=\"#EEEEEE\" bordercolor=\"#888888\">";

      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Начало<br>(дата, время)</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Окончание<br>(дата, время)</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Длительность</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Основание</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Комментарий<br>работника</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Лицо,<br>принявшее решение</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Комментарий лица,<br>принявшего решение</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Статус</h5>"."</td>";
      echo "<td class=\"add_time\" valign=\"middle\" align=\"center\">"."<h5>Управление</h5>"."</td>";
      echo "</tr>";

      $colorMode = 1;
      $color1 = "#ddffff";
      $color3 = "#ffffff";

      for ( $idx = 0; $idx < count( $addTimeInfo ); $idx ++ )
      {
        $addInf = $addTimeInfo[$idx];

        $ta_id = $addInf['id'];
        $ta_start_dt = $addInf['start_datetime'];
        $ta_stop_dt = $addInf['stop_datetime'];
        $ta_duration = $addInf['duration'];

        $ta_reason_description = $addInf['reason_description'];
        $ta_description = $addInf['employee_comment'];
        $ta_SUdescription = $addInf['decision_comment'];
        $ta_approved = $addInf['status'];
        $superUserName = $addInf['supervisor_name'];

        if ( $ta_approved == 0 )
        {
          $approvedStr = journal_status_label("на рассмотрении");
        }
        else if ( $ta_approved == 1 )
        {
          $approvedStr = journal_status_label("принято");
        }
        else if ( $ta_approved == -1 )
        {
          $approvedStr = journal_status_label("отклонено");
        }
        else if ( $ta_approved == 99 OR $ta_approved == 100 OR $ta_approved == 101 )
        {
          $approvedStr = journal_status_label("удалено");
        }

        $time_duration = $ta_duration > 0 ? format_time_( $ta_duration ) : "";

        if ( $colorMode == 0 )
        {
          $color = $color1;
          $colorMode = 1;
        }
        else
        {
          $color = $color3;
          $colorMode = 0;
        }

        $bgcolor = "";
        $accBtnDisabled = "";
        $refBtnDisabled = "";

        $accBtnImg = "vector/accept_small.bmp.svg";
        $refBtnImg = "vector/refuse_small.bmp.svg";

        if ( $ta_approved == 0 )
        {
          $delRestore = "1";
        }
        else if ( $ta_approved == 1 )
        {
          $accBtnDisabled = "disabled";
          $accBtnImg = "vector/acceptDis_small.bmp.svg";
          $delRestore = "1";
          $bgcolor = "#AAFFAA";
        }
        else if ( $ta_approved == -1 )
        {
          $refBtnDisabled = "disabled";
          $refBtnImg = "vector/refuseDis_small.bmp.svg";
          $delRestore = "1";
          $bgcolor = "#FFAAAA";
        }
        else if ( $ta_approved == 99 OR $ta_approved == 100 OR $ta_approved == 101 )
        {
          $accBtnDisabled = "disabled";
          $refBtnDisabled = "disabled";
          $accBtnImg = "vector/acceptDis_small.bmp.svg";
          $refBtnImg = "vector/refuseDis_small.bmp.svg";
          $delRestore = "0";
          $bgcolor = "#DDDDDD";
        }

        echo "<tr bgcolor=\"$color\" bordercolor=\"#888888\">";
        echo "<td class=\"add_time\" width=100 valign=\"middle\" align=\"center\"><h5 class=\"small\">" . html_escape($ta_start_dt) . "</h5></td>";
        echo "<td class=\"add_time\" width=100 valign=\"middle\" align=\"center\"><h5 class=\"small\">" . html_escape($ta_stop_dt) . "</h5></td>";
        echo "<td class=\"add_time\" width=85 valign=\"middle\" align=\"center\"><h5 class=\"small\">" . html_escape($time_duration) . "</h5></td>";
        echo "<td class=\"add_time\" width=100 valign=\"middle\" align=\"left\"><h5 class=\"small\">" . html_escape($ta_reason_description) . "</h5></td>";
        echo "<td class=\"add_time\" width=140 valign=\"middle\" align=\"left\"><h5 class=\"small\">" . html_escape($ta_description) . "</h5></td>";
        echo "<td class=\"add_time\" width=140 valign=\"middle\" align=\"center\"><h5 class=\"small\">" . html_escape($superUserName) . "</h5></td>";
        echo "<td class=\"add_time\" width=140 valign=\"middle\" align=\"left\"><h5 class=\"small\">" . html_escape($ta_SUdescription) . "</h5></td>";
        echo "<td class=\"add_time\" width=115 bgcolor=\"$bgcolor\" valign=\"middle\" align=\"center\">$approvedStr</td>";
        echo "<td class=\"add_time\" width=70 valign=\"middle\" align=\"center\">";

          echo "<table border=0>";
            echo "<tr>";
              echo "<td class=\"nopadding_s\" valign=\"middle\" align=\"center\" border=0>";
                echo "<button class=\"journal-icon-button\" onclick=\"accept_add_time_for_user(" . (int) $ta_id . ", " . html_escape(js_encode($ta_SUdescription)) . ");\" $accBtnDisabled>";
                  echo "<img title=\"Принять\" src=\"img/$accBtnImg\">";
                echo "</button>";
              echo "</td>";
              echo "<td class=\"nopadding_s\" valign=\"middle\" align=\"center\" cellpadding=\"0\" cellspacing=\"0\" border=0>";
                echo "<button class=\"journal-icon-button\" onclick=\"refuse_add_time_for_user(" . (int) $ta_id . ", " . html_escape(js_encode($ta_SUdescription)) . ");\" $refBtnDisabled>";
                  echo "<img title=\"Отклонить\" src=\"img/$refBtnImg\">";
                echo "</button>";
              echo "</td>";
              echo "<td width=\"2\">";
              echo "</td>";
              echo "<td class=\"nopadding_s\" valign=\"middle\" align=\"center\">";
                if ( $delRestore == 1 )
                {
                  echo "<button class=\"journal-icon-button\" onclick=\"mark_as_deleted_add_time_for_user(" . (int) $ta_id . ");\">";
                    echo "<img title=\"Удалить\" src=\"img/vector/delete_small.bmp.svg\">";
                  echo "</button>";
                }
                else
                {
                  echo "<button class=\"journal-icon-button\" onclick=\"mark_as_undeleted_add_time_for_user(" . (int) $ta_id . ");\">";
                    echo "<img title=\"Восстановить\" src=\"img/vector/restore_small.bmp.svg\">";
                  echo "</button>";
                }
              echo "</td>";
            echo "</tr>";
          echo "</table>";

        echo "</td>";
        echo "</tr>";
      }

      echo "</table>";
      echo "</div>";
    echo "</td>";
  echo "</tr>";
echo "</table>";
?>
