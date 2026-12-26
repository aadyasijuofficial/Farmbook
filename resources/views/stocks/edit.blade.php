<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Stock Entry') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('stocks.update', $stock) }}" method="POST" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group mb-3">
                    <label for="crop_type">Crop <span class="text-danger">*</span></label>
                    <input type="text" name="crop_type" id="crop_type" class="form-control @error('crop_type') is-invalid @enderror" value="{{ old('crop_type', $stock->crop_type) }}">
                    @error('crop_type')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="land_id">Land <span class="text-danger">*</span></label>
                    <select name="land_id" id="land_id" class="form-control @error('land_id') is-invalid @enderror">
                        <option value="">-- Select a land --</option>
                        @foreach ($lands as $land)
                            @php
                                $isSelected = old('land_id')
                                    ? old('land_id') == $land->id
                                    : ($stock->land_id ? $stock->land_id == $land->id : $lands->count() === 1);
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
                    <label for="date">Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" id="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date', \Carbon\Carbon::parse($stock->date)->format('Y-m-d')) }}" max="{{ date('Y-m-d') }}">
                    <small class="form-text text-muted" id="date-hint">The date must be on or after this land's plantation year.</small>
                    @error('date')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="green_kg">Green Stock Collected (kg) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="green_kg" id="green_kg" class="form-control @error('green_kg') is-invalid @enderror" value="{{ old('green_kg', $stock->green_kg) }}">
                    @error('green_kg')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="processed_kg">Processed Stock (kg) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="processed_kg" id="processed_kg" class="form-control @error('processed_kg') is-invalid @enderror" value="{{ old('processed_kg', $stock->processed_kg) }}">
                    @error('processed_kg')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Entry
                </button>
                <a href="{{ route('stocks.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>

    <script>
        const landSelect = document.getElementById('land_id');
        const dateInput = document.getElementById('date');
        const dateHint = document.getElementById('date-hint');

        function updateDateLimit() {
            const selectedOption = landSelect.options[landSelect.selectedIndex];
            const year = selectedOption ? selectedOption.getAttribute('data-year') : null;

            if (year) {
                const minDate = year + '-01-01';
                dateInput.setAttribute('min', minDate);
                dateHint.textContent = 'The date must be on or after ' + year + ' (this land\'s plantation year).';
            } else {
                dateInput.removeAttribute('min');
                dateHint.textContent = 'Select a land above to see its earliest allowed date.';
            }
        }

        landSelect.addEventListener('change', function () {
            const selectedOption = landSelect.options[landSelect.selectedIndex];
            const year = selectedOption ? selectedOption.getAttribute('data-year') : null;
            if (year && dateInput.value && dateInput.value < (year + '-01-01')) {
                dateInput.value = '';
            }
            updateDateLimit();
        });

        updateDateLimit();

        document.querySelector('form').addEventListener('submit', function (e) {
            document.querySelectorAll('.client-error').forEach(el => el.remove());

            let hasError = false;

            const fields = [
                { id: 'crop_type', message: 'Please enter the crop.' },
                { id: 'land_id', message: 'Please select a land.' },
                { id: 'date', message: 'Please select a date.' },
                { id: 'green_kg', message: 'Please enter green stock collected (0 if none).' },
                { id: 'processed_kg', message: 'Please enter processed stock (0 if none).' },
            ];

            fields.forEach(function (field) {
                const el = document.getElementById(field.id);
                if (!el.value || !el.value.toString().trim()) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.className = 'text-danger d-block mt-1 client-error';
                    errorEl.textContent = field.message;
                    el.insertAdjacentElement('afterend', errorEl);
                }
            });

            const selectedOption = landSelect.options[landSelect.selectedIndex];
            const year = selectedOption ? selectedOption.getAttribute('data-year') : null;
            if (year && dateInput.value && dateInput.value < (year + '-01-01')) {
                hasError = true;
                const errorEl = document.createElement('span');
                errorEl.className = 'text-danger d-block mt-1 client-error';
                errorEl.textContent = 'The date cannot be before ' + year + ' for this land.';
                dateInput.insertAdjacentElement('afterend', errorEl);
            }

            if (hasError) {
                e.preventDefault();
            }
        });
    </script>
</x-app-layout>