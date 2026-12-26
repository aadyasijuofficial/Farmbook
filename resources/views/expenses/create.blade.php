<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add New Expense') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('expenses.store') }}" method="POST" id="expenseForm" novalidate>
                @csrf

                <div class="form-group mb-3">
                    <label for="land_id">Land <span class="text-danger">*</span></label>
                    <select name="land_id" id="land_id" class="form-control @error('land_id') is-invalid @enderror">
                        <option value="">-- All Lands / Not specific --</option>
                        @foreach ($lands as $land)
                            @php
                                $isSelected = old('land_id')
                                    ? old('land_id') == $land->id
                                    : $lands->count() === 1;
                            @endphp
                            <option value="{{ $land->id }}" data-year="{{ $land->plantation_year }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $land->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('land_id')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="type">Expense Type <span class="text-danger">*</span></label>
                    <select name="type" id="type" class="form-control @error('type') is-invalid @enderror">
                        <option value="">-- Select Type --</option>
                        <option value="transportation" {{ old('type') == 'transportation' ? 'selected' : '' }}>Transportation</option>
                        <option value="electricity" {{ old('type') == 'electricity' ? 'selected' : '' }}>Electricity</option>
                        <option value="other" {{ old('type') == 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('type')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="amount">Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}">
                    @error('amount')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="date">Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" id="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date') }}" max="{{ date('Y-m-d') }}" disabled>
                    <small class="form-text text-muted" id="date-hint">Please select a land first.</small>
                    @error('date')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="notes">Notes (optional)</label>
                    <textarea name="notes" id="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Expense
                </button>
                <a href="{{ route('expenses.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>

    @push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const requiredFieldIds = ['land_id', 'type', 'amount', 'date'];
            const landSelect = document.getElementById('land_id');
            const dateInput = document.getElementById('date');
            const dateHint = document.getElementById('date-hint');
            const maxDate = dateInput.getAttribute('max');

            function updateDateMinFromSelectedLand() {
                const selectedOption = landSelect.options[landSelect.selectedIndex];
                const landId = selectedOption ? selectedOption.value : '';
                const year = selectedOption ? selectedOption.getAttribute('data-year') : '';

                if (!landId) {
                    dateInput.setAttribute('disabled', 'disabled');
                    dateInput.value = '';
                    dateInput.removeAttribute('min');
                    dateHint.textContent = 'Please select a land first.';
                    return;
                }

                dateInput.removeAttribute('disabled');

                if (year) {
                    const minDate = year + '-01-01';
                    dateInput.setAttribute('min', minDate);
                    dateHint.textContent = 'The date must be between ' + year + ' and today for the selected land.';
                    if (dateInput.value && (dateInput.value < minDate || dateInput.value > maxDate)) {
                        dateInput.value = '';
                    }
                } else {
                    dateInput.removeAttribute('min');
                    dateHint.textContent = 'The date cannot be in the future.';
                }
            }

            landSelect.addEventListener('change', updateDateMinFromSelectedLand);
            updateDateMinFromSelectedLand();

            requiredFieldIds.forEach(function (id) {
                const field = document.getElementById(id);
                field.addEventListener('input', function () { clearFieldError(field); });
                field.addEventListener('change', function () { clearFieldError(field); });
            });

            function clearFieldError(field) {
                if (!field.value) {
                    return;
                }
                const next = field.nextElementSibling;
                if (next && next.classList.contains('field-client-error')) {
                    next.remove();
                }
            }

            document.getElementById('expenseForm').addEventListener('submit', function (e) {
                document.querySelectorAll('.field-client-error').forEach(el => el.remove());

                let hasError = false;

                requiredFieldIds.forEach(function (id) {
                    const field = document.getElementById(id);
                    if (!field.value) {
                        hasError = true;
                        const errorEl = document.createElement('span');
                        errorEl.className = 'text-danger d-block mt-1 field-client-error';
                        errorEl.textContent = 'This field is required.';
                        field.insertAdjacentElement('afterend', errorEl);
                    }
                });

                if (dateInput.value && dateInput.value > maxDate) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.className = 'text-danger d-block mt-1 field-client-error';
                    errorEl.textContent = 'The date cannot be in the future.';
                    dateHint.insertAdjacentElement('afterend', errorEl);
                }

                if (hasError) {
                    e.preventDefault();
                }
            });
        });
    </script>
    @endpush

</x-app-layout>