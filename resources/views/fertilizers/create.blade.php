<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add Fertilizer / Pesticide Record') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('fertilizers.store') }}" method="POST" id="fertilizerForm" novalidate>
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
                    <label for="brand_name">Brand Name <span class="text-danger">*</span></label>
                    <input type="text" name="brand_name" id="brand_name" class="form-control @error('brand_name') is-invalid @enderror" value="{{ old('brand_name') }}" placeholder="e.g. Factamfos">
                    @error('brand_name')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="chemical_content">Chemical Content <span class="text-danger">*</span></label>
                    <input type="text" name="chemical_content" id="chemical_content" class="form-control @error('chemical_content') is-invalid @enderror" value="{{ old('chemical_content') }}" placeholder="e.g. Sulphur/Phosphate">
                    @error('chemical_content')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="vendor_name">Vendor / Supplier Name <span class="text-danger">*</span></label>
                    <input type="text" name="vendor_name" id="vendor_name" class="form-control @error('vendor_name') is-invalid @enderror" value="{{ old('vendor_name') }}">
                    @error('vendor_name')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="cost">Cost of Purchase (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="cost" id="cost" class="form-control @error('cost') is-invalid @enderror" value="{{ old('cost') }}">
                    @error('cost')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="dosage_amount">Dosage Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="dosage_amount" id="dosage_amount" class="form-control @error('dosage_amount') is-invalid @enderror" value="{{ old('dosage_amount') }}">
                            @error('dosage_amount')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="dosage_unit">Dosage Unit <span class="text-danger">*</span></label>
                            <select name="dosage_unit" id="dosage_unit" class="form-control @error('dosage_unit') is-invalid @enderror">
                                <option value="">-- Select Unit --</option>
                                <option value="gms_per_cent" {{ old('dosage_unit') == 'gms_per_cent' ? 'selected' : '' }}>Gms / Cent</option>
                                <option value="ml_per_litre" {{ old('dosage_unit') == 'ml_per_litre' ? 'selected' : '' }}>Ml / Litre</option>
                            </select>
                            @error('dosage_unit')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="date_applied">Date of Application <span class="text-danger">*</span></label>
                    <input type="date" lang="en-GB" name="date_applied" id="date_applied" class="form-control @error('date_applied') is-invalid @enderror" value="{{ old('date_applied') }}" max="{{ date('Y-m-d') }}" disabled>
                    <small class="form-text text-muted" id="date-hint">Please select a land first.</small>
                    @error('date_applied')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="climate">Climate of the Day </label>
                    <select name="climate" id="climate" class="form-control @error('climate') is-invalid @enderror">
                        <option value="">-- Select Climate --</option>
                        <option value="sunny" {{ old('climate') == 'sunny' ? 'selected' : '' }}>Sunny</option>
                        <option value="cloudy" {{ old('climate') == 'cloudy' ? 'selected' : '' }}>Cloudy</option>
                        <option value="slight_rainy" {{ old('climate') == 'slight_rainy' ? 'selected' : '' }}>Slight Rainy</option>
                        <option value="rainy" {{ old('climate') == 'rainy' ? 'selected' : '' }}>Rainy</option>
                    </select>
                    @error('climate')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="observation">Observation </label>
                    <textarea name="observation" id="observation" class="form-control" rows="2" placeholder="What was the result of the application?">{{ old('observation') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Record
                </button>
                <a href="{{ route('fertilizers.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>

    @push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const requiredFieldIds = [
                'land_id',
                'brand_name',
                'chemical_content',
                'vendor_name',
                'cost',
                'dosage_amount',
                'dosage_unit',
                'date_applied',
            ];

            const landSelect = document.getElementById('land_id');
            const dateInput = document.getElementById('date_applied');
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

            // Clear a field's own error message live, as soon as it's filled in,
            // instead of leaving stale "This field is required." text until the
            // next submit attempt.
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

            document.getElementById('fertilizerForm').addEventListener('submit', function (e) {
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