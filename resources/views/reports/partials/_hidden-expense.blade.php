{{-- Preserves the Expense tab's filter state --}}
<input type="hidden" name="expense_period_type" value="{{ $expensePeriodType }}">
<input type="hidden" name="expense_type_filter" value="{{ $expenseTypeFilter }}">
<input type="hidden" name="expense_date" value="{{ $expenseAnchorDate }}">
<input type="hidden" name="expense_month" value="{{ $expenseMonthInput }}">
<input type="hidden" name="expense_season_year" value="{{ $expenseSeasonYear }}">
<input type="hidden" name="expense_calendar_year" value="{{ $expenseCalendarYear }}">
<input type="hidden" name="expense_range_start" value="{{ $expenseRangeStartInput }}">
<input type="hidden" name="expense_range_end" value="{{ $expenseRangeEndInput }}">