{{-- Preserves the Income tab's filter state --}}
<input type="hidden" name="income_period_type" value="{{ $incomePeriodType }}">
<input type="hidden" name="income_crop_filter" value="{{ $incomeCropFilter }}">
<input type="hidden" name="income_land_filter" value="{{ $incomeLandFilter }}">
<input type="hidden" name="income_month" value="{{ $incomeMonthInput }}">
<input type="hidden" name="income_season_year" value="{{ $incomeSeasonYear }}">
<input type="hidden" name="income_calendar_year" value="{{ $incomeCalendarYear }}">
<input type="hidden" name="income_range_start" value="{{ $incomeRangeStartInput }}">
<input type="hidden" name="income_range_end" value="{{ $incomeRangeEndInput }}">