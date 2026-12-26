<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Labour Expense') }}
        </h2>
    </x-slot>

    @php
        // Rebuild the "per labourer" rows either from old() input (if a
        // previous submission failed validation) or from the record's
        // existing items. Falls back to one blank row if there's nothing
        // to show yet, same as the create form.
        $oldLabourerIds = old('labourer_ids');
        $oldLabourerAmounts = old('labourer_amounts');

        if ($oldLabourerIds) {
            $itemRows = collect($oldLabourerIds)->map(function ($labourerId, $index) use ($oldLabourerAmounts) {
                return ['labourer_id' => $labourerId, 'amount' => $oldLabourerAmounts[$index] ?? ''];
            })->values();
        } else {
            $itemRows = $labourExpense->items->map(function ($item) {
                return ['labourer_id' => $item->labourer_id, 'amount' => $item->amount];
            })->values();
        }

        if ($itemRows->isEmpty()) {
            $itemRows = collect([['labourer_id' => '', 'amount' => '']]);
        }

        $initialLandId = old('land_id.0', $labourExpense->land_id);
    @endphp

    <div class="card">
        <div class="card-body">
            <form action="{{ route('labour.update', $labourExpense) }}" method="POST" id="labourForm" novalidate>
                @csrf
                @method('PUT')

                {{-- All lands, used to populate the Land(s) dropdown directly,
                     regardless of entry type. --}}
                <script type="application/json" id="allLandsJson">{!! $lands->map(fn ($land) => ['id' => $land->id, 'name' => $land->name, 'year' => $land->plantation_year])->values()->toJson() !!}</script>

                <div class="form-group mb-3 position-relative">
                    <label for="land_dropdown_btn">Land(s) <span id="land-required-star" class="text-danger" style="display: none;">*</span></label>
                    <button type="button" id="land_dropdown_btn" class="form-control text-start d-flex justify-content-between align-items-center @error('land_id') is-invalid @enderror" disabled>
                        <span id="land_dropdown_label">-- Select land(s) --</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div id="land_dropdown_panel" class="border rounded shadow-sm bg-white p-2" style="display: none; position: absolute; z-index: 10; width: 100%; max-height: 220px; overflow-y: auto;"></div>
                    @error('land_id')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="date">Date <span class="text-danger">*</span></label>
                    <div class="position-relative">
                        <input type="text" name="date" id="date" autocomplete="off" placeholder="dd/mm/yyyy" class="form-control date-field-input @error('date') is-invalid @enderror" value="{{ old('date', $labourExpense->date) }}" max="{{ date('Y-m-d') }}">
                        <i class="fas fa-calendar-alt" id="date-icon" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); color: #6c757d; cursor: pointer; pointer-events: auto;"></i>
                    </div>
                    <small class="form-text text-muted" id="date-hint"></small>
                    @error('date')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label>Entry Type</label>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" id="type_daily" name="type" value="daily_total" class="custom-control-input" {{ old('type', $labourExpense->type) === 'daily_total' ? 'checked' : '' }}>
                        <label class="custom-control-label" for="type_daily">Daily Total</label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" id="type_weekly" name="type" value="weekly_total" class="custom-control-input" {{ old('type', $labourExpense->type) === 'weekly_total' ? 'checked' : '' }}>
                        <label class="custom-control-label" for="type_weekly">Weekly Total</label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" id="type_per_labourer" name="type" value="per_labourer" class="custom-control-input" {{ old('type', $labourExpense->type) === 'per_labourer' ? 'checked' : '' }}>
                        <label class="custom-control-label" for="type_per_labourer">Per Labourer</label>
                    </div>
                </div>

                {{-- Daily / Weekly Total Section --}}
                <div id="dailyTotalAmountSection" class="form-group mb-3">
                    <label for="total_amount" id="total_amount_label">Total Amount Paid (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="total_amount" id="total_amount" class="form-control @error('total_amount') is-invalid @enderror" value="{{ old('total_amount', $labourExpense->type !== 'per_labourer' ? $labourExpense->total_amount : '') }}" placeholder="e.g. 1600">
                    @error('total_amount')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Per Labourer Section --}}
                <div id="perLabourerSection" class="form-group mb-3" style="display: none;">
                    <label>Labourers <span id="labourers-required-star" class="text-danger" style="display: none;">*</span></label>
                    <div id="labourerRows">
                        @foreach ($itemRows as $row)
                            <div class="row mb-2 labourer-row">
                                <div class="col-6">
                                    <select name="labourer_ids[]" class="form-control labourer-select">
                                        <option value="">-- Select Labourer --</option>
                                        @foreach ($labourers as $labourer)
                                            <option value="{{ $labourer->id }}" data-rate="{{ $labourer->default_rate }}" {{ (string) $row['labourer_id'] === (string) $labourer->id ? 'selected' : '' }}>
                                                {{ $labourer->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4">
                                    <input type="number" step="0.01" min="0" name="labourer_amounts[]" class="form-control" placeholder="Amount (₹)" value="{{ $row['amount'] }}">
                                </div>
                                <div class="col-2">
                                    <button type="button" class="btn btn-danger btn-sm removeRowBtn"><i class="fas fa-times"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="addRowBtn" class="btn btn-secondary btn-sm mt-2">
                        <i class="fas fa-plus"></i> Add Another Labourer
                    </button>
                    <div class="mt-3">
                        <strong>Total Cost: ₹<span id="liveTotal">0.00</span></strong>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="notes">Notes (optional)</label>
                    <textarea name="notes" id="notes" class="form-control" rows="2">{{ old('notes', $labourExpense->notes) }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Expense
                </button>
                <a href="{{ route('labour.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>

    @push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
    <style>
        .date-field-input {
            padding-right: 2.25rem;
        }
    </style>
    @endpush

    @push('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // On the edit form the land this expense already belongs to
            // should be pre-checked when the land list is first built.
            const initialLandId = {{ $initialLandId ? (int) $initialLandId : 'null' }};

            // Date field: displays/accepts dd/mm/yyyy, but the value that
            // actually gets submitted to the server stays in Y-m-d format
            // (validation and the min/max date comparisons in the controller
            // depend on that format).
            const datePicker = flatpickr('#date', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true,
                maxDate: '{{ date('Y-m-d') }}',
                defaultDate: '{{ old('date', $labourExpense->date) }}' || null,
            });

            // Bring back the calendar icon the native date input used to
            // show — clicking it opens the picker, same as before.
            document.getElementById('date-icon').addEventListener('click', function () {
                datePicker.open();
            });
            const dailyRadio = document.getElementById('type_daily');
            const weeklyRadio = document.getElementById('type_weekly');
            const perLabourerRadio = document.getElementById('type_per_labourer');
            const dailyAmountSection = document.getElementById('dailyTotalAmountSection');
            const totalAmountLabel = document.getElementById('total_amount_label');
            const perLabourerSection = document.getElementById('perLabourerSection');
            const labourerRows = document.getElementById('labourerRows');
            const addRowBtn = document.getElementById('addRowBtn');
            const liveTotal = document.getElementById('liveTotal');
            const labourersRequiredStar = document.getElementById('labourers-required-star');
            const landDropdownBtn = document.getElementById('land_dropdown_btn');
            const landDropdownPanel = document.getElementById('land_dropdown_panel');
            const landDropdownLabel = document.getElementById('land_dropdown_label');
            const allLands = JSON.parse(document.getElementById('allLandsJson').textContent || '[]');

            function setPerLabourerInputsDisabled(disabled) {
                perLabourerSection.querySelectorAll('select, input').forEach(function (el) {
                    el.disabled = disabled;
                });
            }

            // Land(s) selection is independent of entry type — always
            // choose from all of the user's lands.
            function toggleSections() {
                if (dailyRadio.checked || weeklyRadio.checked) {
                    dailyAmountSection.style.display = 'block';
                    perLabourerSection.style.display = 'none';
                    totalAmountLabel.innerHTML = (weeklyRadio.checked ? 'Total Amount Paid for the Week (₹)' : 'Total Amount Paid (₹)') + ' <span class="text-danger">*</span>';
                    labourersRequiredStar.style.display = 'none';
                    setPerLabourerInputsDisabled(true);
                } else {
                    dailyAmountSection.style.display = 'none';
                    perLabourerSection.style.display = 'block';
                    labourersRequiredStar.style.display = 'inline';
                    setPerLabourerInputsDisabled(false);
                }
            }

            function showAllLandsInDropdown(selectedId) {
                landDropdownPanel.innerHTML = '';

                if (allLands.length === 0) {
                    landDropdownBtn.setAttribute('disabled', 'disabled');
                    landDropdownLabel.textContent = '-- No lands added yet --';
                    datePicker.set('minDate', null);
                    document.getElementById('date-hint').textContent = '';
                    return;
                }

                landDropdownBtn.removeAttribute('disabled');

                allLands.forEach(function (land, index) {
                    const isChecked = selectedId
                        ? String(selectedId) === String(land.id)
                        : allLands.length === 1;
                    const wrapper = document.createElement('div');
                    wrapper.className = 'form-check py-1';
                    wrapper.innerHTML = '<input class="form-check-input land-checkbox" type="radio" name="land_id[]" value="' + land.id + '" id="land_check_' + land.id + '" data-year="' + (land.year || '') + '"' + (isChecked ? ' checked' : '') + '>' +
                        '<label class="form-check-label w-100" for="land_check_' + land.id + '">' + land.name + '</label>';
                    landDropdownPanel.appendChild(wrapper);
                });

                landDropdownPanel.querySelectorAll('.land-checkbox').forEach(function (cb) {
                    cb.addEventListener('change', function () {
                        updateLandCheckboxLabel();
                        updateDateMinFromSelectedLand();
                    });
                });

                updateLandCheckboxLabel();
                updateDateMinFromSelectedLand();
            }

            dailyRadio.addEventListener('change', toggleSections);
            weeklyRadio.addEventListener('change', toggleSections);
            perLabourerRadio.addEventListener('change', toggleSections);

            function updateLandCheckboxLabel() {
                const checked = Array.from(landDropdownPanel.querySelectorAll('.land-checkbox')).filter(cb => cb.checked);
                if (checked.length === 0) {
                    landDropdownLabel.textContent = 'None selected';
                } else if (checked.length === 1) {
                    landDropdownLabel.textContent = checked[0].closest('.form-check').querySelector('label').textContent.trim();
                } else {
                    landDropdownLabel.textContent = checked.map(cb => cb.closest('.form-check').querySelector('label').textContent.trim()).join(', ');
                }
            }

            function getSelectedLandYear() {
                const checkedRadio = landDropdownPanel.querySelector('.land-checkbox:checked');
                return checkedRadio ? checkedRadio.getAttribute('data-year') : '';
            }

            function updateDateMinFromSelectedLand() {
                const dateInput = document.getElementById('date');
                const dateHint = document.getElementById('date-hint');
                const year = getSelectedLandYear();

                if (year) {
                    const minDate = year + '-01-01';
                    datePicker.set('minDate', minDate);
                    dateHint.textContent = 'The date must be on or after ' + year + ' (plantation year for the selected land).';
                    if (dateInput.value && dateInput.value < minDate) {
                        datePicker.clear();
                    }
                } else {
                    datePicker.set('minDate', null);
                    dateHint.textContent = '';
                }
            }

            landDropdownBtn.addEventListener('click', function () {
                landDropdownPanel.style.display = landDropdownPanel.style.display === 'none' ? 'block' : 'none';
            });

            document.addEventListener('click', function (e) {
                if (!landDropdownBtn.contains(e.target) && !landDropdownPanel.contains(e.target)) {
                    landDropdownPanel.style.display = 'none';
                }
            });

            showAllLandsInDropdown(initialLandId);

            function calculateTotal() {
                let total = 0;
                document.querySelectorAll('input[name="labourer_amounts[]"]').forEach(function (input) {
                    const value = parseFloat(input.value) || 0;
                    total += value > 0 ? value : 0;
                });
                liveTotal.textContent = total.toFixed(2);
            }

            function attachRowEvents(row) {
                const select = row.querySelector('.labourer-select');
                const amountInput = row.querySelector('input[name="labourer_amounts[]"]');
                const removeBtn = row.querySelector('.removeRowBtn');

                select.addEventListener('change', function () {
                    const selectedOption = select.options[select.selectedIndex];
                    const rate = selectedOption.getAttribute('data-rate');
                    if (rate && !amountInput.value) {
                        amountInput.value = rate;
                        calculateTotal();
                    }
                });

                amountInput.addEventListener('input', calculateTotal);

                removeBtn.addEventListener('click', function () {
                    if (document.querySelectorAll('.labourer-row').length > 1) {
                        row.remove();
                        calculateTotal();
                    }
                });
            }

            document.querySelectorAll('.labourer-row').forEach(attachRowEvents);

            addRowBtn.addEventListener('click', function () {
                const newRow = labourerRows.querySelector('.labourer-row').cloneNode(true);
                newRow.querySelector('.labourer-select').value = '';
                newRow.querySelector('input[name="labourer_amounts[]"]').value = '';
                labourerRows.appendChild(newRow);
                attachRowEvents(newRow);
            });

            toggleSections();
            calculateTotal();

            document.getElementById('labourForm').addEventListener('submit', function (e) {
                const dateInput = document.getElementById('date');
                const totalAmountInput = document.getElementById('total_amount');
                const minYear = getSelectedLandYear();

                document.querySelectorAll('.date-client-error, .amount-client-error, .labourer-row-client-error').forEach(el => el.remove());

                let hasError = false;

                if (!dateInput.value) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.className = 'text-danger d-block mt-1 date-client-error';
                    errorEl.textContent = 'Please select a date.';
                    dateInput.insertAdjacentElement('afterend', errorEl);
                } else if (minYear && dateInput.value < (minYear + '-01-01')) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.className = 'text-danger d-block mt-1 date-client-error';
                    errorEl.textContent = 'The date cannot be before ' + minYear + ' for the selected land.';
                    dateInput.insertAdjacentElement('afterend', errorEl);
                }

                if ((dailyRadio.checked || weeklyRadio.checked) && !totalAmountInput.value) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.className = 'text-danger d-block mt-1 amount-client-error';
                    errorEl.textContent = 'Please enter the total amount paid.';
                    totalAmountInput.insertAdjacentElement('afterend', errorEl);
                } else if ((dailyRadio.checked || weeklyRadio.checked) && parseFloat(totalAmountInput.value) < 0) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.className = 'text-danger d-block mt-1 amount-client-error';
                    errorEl.textContent = 'Amount cannot be negative.';
                    totalAmountInput.insertAdjacentElement('afterend', errorEl);
                }

                if (perLabourerRadio.checked) {
                    document.querySelectorAll('.labourer-row').forEach(function (row) {
                        const select = row.querySelector('.labourer-select');
                        const input = row.querySelector('input[name="labourer_amounts[]"]');

                        if (!select.value) {
                            hasError = true;
                            const errorEl = document.createElement('span');
                            errorEl.className = 'text-danger d-block mt-1 labourer-row-client-error';
                            errorEl.textContent = 'This field is required.';
                            select.insertAdjacentElement('afterend', errorEl);
                        }

                        if (input.value !== '' && parseFloat(input.value) < 0) {
                            hasError = true;
                            const errorEl = document.createElement('span');
                            errorEl.className = 'text-danger d-block mt-1 amount-client-error';
                            errorEl.textContent = 'Amount cannot be negative.';
                            input.insertAdjacentElement('afterend', errorEl);
                        }
                    });
                }

                if (hasError) {
                    e.preventDefault();
                }
            });
        });
    </script>
    @endpush

</x-app-layout>