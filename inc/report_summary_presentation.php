<?php

require_once __DIR__ . '/output.php';
require_once __DIR__ . '/time_format.php';
require_once __DIR__ . '/work_duration.php';
require_once __DIR__ . '/calendar.php';
require_once __DIR__ . '/date_range.php';

function redmine_represent( $timeIn )
{

$timeInSrc = $timeIn;

  $hours = floor($timeIn / 3600);
  $timeIn = $timeIn - $hours * 3600;

  $minutes = round( $timeIn / 3600, 3 );

  $hoursStr = (string)$hours;

  $minutesStr = (string)$minutes;

  $minutesStrLen = strlen( $minutesStr );

  $minutesStr = substr( $minutesStr, 2, 2 );

  $result = $hoursStr.".".$minutesStr;

  return $result;
}

function report_summary_metric($imagePath, $description, $valueContent)
{
  $escapedDescription = html_escape($description);
  $escapedImagePath = html_escape($imagePath);

  return '<div class="time_rep report-summary-metric" title="' . $escapedDescription . '">'
    . '<div class="report_no_padding_rep"><img title="' . $escapedDescription . '" src="' . $escapedImagePath . '" alt=""></div>'
    . '<div class="report_no_padding_rep">' . $valueContent . '</div>'
    . '</div>';
}

function get_results_cell_content_by_stat( $stats, $index, $cellWidth, $userID, $defaultStartTimeStr, $user_allowedDelay, $resType, &$typeShowed, &$headContent )
{
  $days_dates_set = $stats[0][$index];
  // echo $stats[0][0];

  $days_dates_results = $stats[13];


  $new_days_dates_set = DayIncDN( $days_dates_set, 1 );

  $contentDT = "";
  $content = "";

  foreach( $days_dates_results as $results )
  {
    if ( $results[1] == $new_days_dates_set AND $results[5] == $resType )
    {
      if ( $typeShowed == 0 )
      {
        $typeShowed = 1;

        if ( $resType == 1 OR $resType == 2 )
        {
          $contentDT  = "<td class=\"report_no_padding\" valign=\"middle\" align=\"center\">";
          $contentDT .=   "<div class=\"report_head_left_date_rep_period\" id=\"report_head_left_date_rep_period\">";
          $contentDT .=     "<h5 class=\"smallBlack\">Итог за период:<br></h5>";
          $contentDT .=     "<h6 class=\"mism1\"><br>$results[0]<br>-<br>$results[1]</h6>";
          $contentDT .=   "</div>";
          $contentDT .= "</td>";
          $headContent = $contentDT;
        }

        else if ( $resType == 3 )
        {
          $contentDT  = "<td class=\"report_no_padding\" valign=\"middle\" align=\"center\">";
          $contentDT .=   "<div class=\"report_head_left_date_rep_week\" id=\"report_head_left_date_cert\">";
          $contentDT .=     "<h5 class=\"smallBlack\">Итог за<br>неделю";
          $contentDT .=   "</div>";
          $contentDT .= "</td>";
          $headContent = $contentDT;
        }
        else if ( $resType == 4 ) {
          $monthName = GetMonthNameByDate( $days_dates_set );
          $contentDT  = "<td class=\"report_no_padding\" valign=\"middle\" align=\"center\">";
          $contentDT .=   "<div class=\"report_head_left_date_rep_month\" id=\"report_head_left_date_cert\">";
          $contentDT .=     "<h5 class=\"smallBlack\">Итог за<br>месяц:<br><h6 class=\"mism1\">".$monthName;
          $contentDT .=   "</div>";
          $contentDT .= "</td>";
          $headContent = $contentDT;
        }
        else if ( $resType == 5 )
        {
          $QuarterNum = GetQuarterRomNumByDate( $days_dates_set );
          $contentDT  = "<td class=\"report_no_padding\" valign=\"middle\" align=\"center\">";
          $contentDT .=   "<div class=\"report_head_left_date_rep_quarter\" id=\"report_head_left_date_cert\">";
          $contentDT .=     "<h5 class=\"smallBlack\">Итог за<br><h6 class=\"mism1\">$QuarterNum<h5 class=\"smallBlack\">квартал";
          $contentDT .=   "</div>";
          $contentDT .= "</td>";
          $headContent = $contentDT;
        }
        else if ( $resType == 6 )
        {
          $YearNum = GetCurrentYearD( $days_dates_set );
          $contentDT  = "<td class=\"report_no_padding\" valign=\"middle\" align=\"center\">";
          $contentDT .=   "<div class=\"report_head_left_date_rep_year\" id=\"report_head_left_date_cert\">";
          $contentDT .=     "<h5 class=\"smallBlack\">Итог за<br><h6 class=\"mism1\">$YearNum<h5 class=\"smallBlack\">год";
          $contentDT .=   "</div>";
          $contentDT .= "</td>";
          $headContent = $contentDT;
        }
      }

      if ( $results[2] < $results[6]  )
      {
	$resultColor = "#FFDDDD";
        $timeSpendImg = "img/vector/workTimeBad.png.svg";
        $lunchImg = "img/vector/lunchTimeBad.png.svg";
        $addTimeImg = "img/vector/AddworkTimeBad.png.svg";
        $pauseTimeImg = "img/vector/PauseTimeBad.png.svg";
        $addTimeListImg = "img/vector/AddworkTimeListBad.png.svg";
        $penaltyImg = "img/vector/PenaltyBad.png.svg";
        $overloadImg = "img/vector/OverloadgBad.png.svg";
        $overloadTitle = "недоработка до нормы за указанный интервал времени";
        $normImg = "img/vector/NormBad.png.svg";
        $overloadAbsolute = $results[6] - $results[2];
      }
      else
      {
	$resultColor = "#DDFFDD";
        $timeSpendImg = "img/vector/workTimeGood.png.svg";
        $lunchImg = "img/vector/lunchTimeGood.png.svg";
        $addTimeImg = "img/vector/AddworkTimeGood.png.svg";
        $pauseTimeImg = "img/vector/PauseTimeGood.png.svg";
        $addTimeListImg = "img/vector/AddworkTimeListGood.png.svg";
        $penaltyImg = "img/vector/PenaltyGood.png.svg";
        $overloadImg = "img/vector/OverloadGood.png.svg";
        $overloadTitle = "переработка сверх нормы за указанный интервал времени";
        $normImg = "img/vector/NormGood.png.svg";
        $overloadAbsolute = $results[2] - $results[6];
      }

      $content .= "<td class=\"report_no_padding\" bgcolor=\"$resultColor\" bordercolor=\"#888888\" valign=\"top\" align=\"left\">";
      $content .=   "<div class=\"report_body_head_summary\">";

      $Val2 = (int)($results[2]);
      $Val4 = (int)($results[4]);
      $Val3 = (int)($results[3]);
      $Val9 = (int)($results[9]);

$Val = $Val2 + $Val4 - $Val3 + $Val9;
      $content .= report_summary_metric(
        $timeSpendImg,
        'Фактическая наработка за указанный интервал времени без учета обеда',
        format_time_d_hhmmss_pure_styled($Val)
      );

      $Val = (int)($results[4]);
      $content .= report_summary_metric(
        $lunchImg,
        'Обеденное время за указанный интервал времени',
        format_time_d_hhmmss_pure_styled($Val)
      );

      $Val = (int)($results[3]);
      $content .= report_summary_metric(
        $addTimeImg,
        'Рабочее время вне офиса за указанный интервал времени: принятое время без повторного учета совпадающих интервалов',
        format_time_d_hhmmss_pure_styled($Val)
      );

      $Val = (int)($results[9]);
      $content .= report_summary_metric(
        $pauseTimeImg,
        'Приостановки учета времени за указанный интервал времени',
        format_time_d_hhmmss_pure_styled($Val)
      );

      $Val = (int)($results[7]);
      $ValC = (int)($results[8]);
      $ValP = $ValC * 1000;
      $penaltyContent = format_time_d_hhmmss_pure_styled($Val);
      if ($ValC > 0)
      {
        $penaltyContent .= "<h3 class=\"small1\"> [".(string)$ValC."x1000 = ".$ValP."р]</h3>";
      }
      $content .= report_summary_metric(
        $penaltyImg,
        'Штрафные санкции за опоздание по неуважительной причине за указанный интервал времени',
        $penaltyContent
      );

      $content .=        "<div class = \"result\">";
      $content .=             "<h5 class=\"middleSmall\">Итог:</h5>";

      $content .=        "</div>";

      $content .=        "<div class=\"report-summary-total\">";
      $ValNormBeforeLeaves = isset($results[10]) ? (int)($results[10]) : (int)($results[6]);
      $ValLeaveHours = isset($results[11]) ? (int)($results[11]) : 0;
      $ValNormAfterLeaves = (int)($results[6]);
      $ValFact = (int)($results[2]);

      $ValRedmine = redmine_represent($ValFact);

      $content .= "<h5 class=\"middle\" title=\"Норма часов за период с учетом календаря: рабочие дни отпуска и больничного при неделе менее 40 часов учитываются как 8 часов, предпраздничные — как 7 часов; отсутствие показано отдельно\"> "
        . format_time_d_hhmmss_pure_HH($ValNormBeforeLeaves)
        . " - Норма по ТК (ч.)</h5></br>";

      if ($ValLeaveHours > 0) {
        $content .= "<h5 class=\"middle\" title=\"Расчётные часы рабочих дней отпуска и больничного, вычитаемые из нормы за выбранный период\"> "
          . format_time_d_hhmmss_pure_HH($ValLeaveHours)
          . " - Отсутствие (ч.)</h5></br>";
      }

      $content .= "<h5 class=\"middle\" title=\"Норма часов к отработке после вычета отпуска и больничного\"> "
        . format_time_d_hhmmss_pure_HH($ValNormAfterLeaves)
        . " - По плану (ч.)</h5></br>";

      $content .= "<span class=\"report-summary-fact\" title=\"Фактически отработанное время за выбранный период\">"
        . format_time_d_hhmmss_pure_styled($ValFact)
        . "(" . $ValRedmine . ")"
        . "</span><h5 class=\"middle\" title=\"Фактически отработанное время за выбранный период\"> - Факт </h5>";      $content .=        "</div>";

      $content .=      "</div>";

     $content .=   "</div>";
     $content .= "</td>";
    }
  }

  return $content;
}
