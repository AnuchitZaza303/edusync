<?php

namespace App\Helpers;

class ThaiHolidayHelper {
    
    // Fixed public holidays in format MM-DD
    private static $fixedHolidays = [
        '01-01' => 'วันขึ้นปีใหม่',
        '04-06' => 'วันจักรี',
        '04-13' => 'วันสงกรานต์',
        '04-14' => 'วันสงกรานต์',
        '04-15' => 'วันสงกรานต์',
        '05-01' => 'วันแรงงานแห่งชาติ',
        '05-04' => 'วันฉัตรมงคล',
        '06-03' => 'วันเฉลิมพระชนมพรรษา สมเด็จพระนางเจ้าสุทิดาฯ',
        '07-28' => 'วันเฉลิมพระชนมพรรษา พระบาทสมเด็จพระเจ้าอยู่หัวฯ',
        '08-12' => 'วันแม่แห่งชาติ',
        '10-13' => 'วันนวมินทรมหาราช',
        '10-23' => 'วันปิยมหาราช',
        '12-05' => 'วันพ่อแห่งชาติ',
        '12-10' => 'วันรัฐธรรมนูญ',
        '12-31' => 'วันสิ้นปี'
    ];

    // Lunar holidays (pre-calculated for 2024-2030 to avoid complex lunar algorithms)
    // format: YYYY-MM-DD
    private static $lunarHolidays = [
        // 2024
        '2024-02-24' => 'วันมาฆบูชา',
        '2024-02-26' => 'ชดเชยวันมาฆบูชา',
        '2024-05-22' => 'วันวิสาขบูชา',
        '2024-07-20' => 'วันอาสาฬหบูชา',
        '2024-07-21' => 'วันเข้าพรรษา',
        '2024-07-22' => 'ชดเชยวันเข้าพรรษา',
        // 2025
        '2025-02-13' => 'วันมาฆบูชา',
        '2025-05-11' => 'วันวิสาขบูชา',
        '2025-05-12' => 'ชดเชยวันวิสาขบูชา',
        '2025-07-10' => 'วันอาสาฬหบูชา',
        '2025-07-11' => 'วันเข้าพรรษา',
        // 2026
        '2026-03-03' => 'วันมาฆบูชา',
        '2026-05-31' => 'วันวิสาขบูชา',
        '2026-06-01' => 'ชดเชยวันวิสาขบูชา',
        '2026-07-29' => 'วันอาสาฬหบูชา',
        '2026-07-30' => 'วันเข้าพรรษา',
        // 2027
        '2027-02-20' => 'วันมาฆบูชา',
        '2027-02-22' => 'ชดเชยวันมาฆบูชา',
        '2027-05-20' => 'วันวิสาขบูชา',
        '2027-07-18' => 'วันอาสาฬหบูชา',
        '2027-07-19' => 'วันเข้าพรรษา',
        // 2028
        '2028-02-09' => 'วันมาฆบูชา',
        '2028-05-08' => 'วันวิสาขบูชา',
        '2028-07-06' => 'วันอาสาฬหบูชา',
        '2028-07-07' => 'วันเข้าพรรษา',
        // 2029
        '2029-02-27' => 'วันมาฆบูชา',
        '2029-05-28' => 'วันวิสาขบูชา',
        '2029-07-25' => 'วันอาสาฬหบูชา',
        '2029-07-26' => 'วันเข้าพรรษา',
        // 2030
        '2030-02-16' => 'วันมาฆบูชา',
        '2030-02-18' => 'ชดเชยวันมาฆบูชา',
        '2030-05-17' => 'วันวิสาขบูชา',
        '2030-07-14' => 'วันอาสาฬหบูชา',
        '2030-07-15' => 'วันเข้าพรรษา',
    ];

    /**
     * Get all holidays for a specific year and month
     * Returns array: ['day' => 'Holiday Name']
     */
    public static function getHolidaysForMonth($year, $month, $customHolidays = []) {
        $holidays = [];
        $daysInMonth = (int) date('t', mktime(0, 0, 0, (int)$month, 1, (int)$year));

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateStr = sprintf("%04d-%02d-%02d", $year, $month, $day);
            $mmDd = sprintf("%02d-%02d", $month, $day);

            // 1. Check Custom Holidays First (can override defaults)
            if (isset($customHolidays[$dateStr])) {
                $holidays[$day] = $customHolidays[$dateStr];
                continue;
            }

            // 2. Check Fixed Holidays
            if (isset(self::$fixedHolidays[$mmDd])) {
                $holidays[$day] = self::$fixedHolidays[$mmDd];
                continue;
            }

            // 3. Check Lunar Holidays
            if (isset(self::$lunarHolidays[$dateStr])) {
                $holidays[$day] = self::$lunarHolidays[$dateStr];
                continue;
            }
        }

        // 4. Calculate Substitution Holidays for Fixed Holidays
        $substitutions = self::calculateSubstitutionsForMonth($year, $month);
        foreach ($substitutions as $day => $name) {
            $dateStr = sprintf("%04d-%02d-%02d", $year, $month, $day);
            if (!isset($customHolidays[$dateStr]) && !isset($holidays[$day])) {
                $holidays[$day] = $name;
            }
        }

        return $holidays;
    }

    private static function calculateSubstitutionsForMonth($year, $month) {
        $subs = [];
        foreach (self::$fixedHolidays as $mmDd => $name) {
            $parts = explode('-', $mmDd);
            $hMonth = (int)$parts[0];
            $hDay = (int)$parts[1];
            
            $ts = strtotime(sprintf("%04d-%02d-%02d", $year, $hMonth, $hDay));
            $w = date('w', $ts); // 0 = Sun, 6 = Sat
            
            if ($w == 0 || $w == 6) {
                $subTs = strtotime('next monday', $ts);
                
                // Keep moving forward if the substitution day is already a holiday
                while(true) {
                    $subMmDd = date('m-d', $subTs);
                    $subDateStr = date('Y-m-d', $subTs);
                    
                    if (isset(self::$fixedHolidays[$subMmDd]) || isset(self::$lunarHolidays[$subDateStr])) {
                        $subTs = strtotime('+1 day', $subTs);
                    } else {
                        break;
                    }
                }
                
                $subMonth = (int)date('m', $subTs);
                $subDay = (int)date('d', $subTs);
                
                if ($subMonth == $month) {
                    $subs[$subDay] = 'ชดเชย' . $name;
                }
            }
        }
        
        return $subs;
    }

    /**
     * Get array of Year-Month strings (YYYY-MM) for a given term
     */
    public static function getMonthsInTerm($year, $semester, $termStartDate = null, $termEndDate = null) {
        $months = [];
        
        // If start/end dates are provided, use them
        if (!empty($termStartDate) && !empty($termEndDate)) {
            $start = strtotime($termStartDate);
            $end = strtotime($termEndDate);
            
            if ($start && $end && $start <= $end) {
                $startMonth = (int)date('m', $start);
                $startYear = (int)date('Y', $start);
                $endMonth = (int)date('m', $end);
                $endYear = (int)date('Y', $end);
                
                $currentYear = $startYear;
                $currentMonth = $startMonth;
                
                while ($currentYear < $endYear || ($currentYear == $endYear && $currentMonth <= $endMonth)) {
                    $months[] = sprintf("%04d-%02d", $currentYear, $currentMonth);
                    $currentMonth++;
                    if ($currentMonth > 12) {
                        $currentMonth = 1;
                        $currentYear++;
                    }
                }
                return $months;
            }
        }
        
        // Fallback to defaults based on semester if dates not provided or invalid
        // $year is the academic year (e.g. 2024 for 2567)
        if ((int)$semester === 1) {
            // Semester 1: May to October
            $months = [
                $year . '-05',
                $year . '-06',
                $year . '-07',
                $year . '-08',
                $year . '-09',
                $year . '-10',
            ];
        } else {
            // Semester 2: November to March (next year)
            $nextYear = (int)$year + 1;
            $months = [
                $year . '-11',
                $year . '-12',
                $nextYear . '-01',
                $nextYear . '-02',
                $nextYear . '-03',
            ];
        }
        
        return $months;
    }
}
