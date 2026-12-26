<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Record New Sale') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('sales.store') }}" method="POST" novalidate>
                @csrf

                <div class="form-group mb-3">
                    <label for="crop_type">Crop <span class="text-danger">*</span></label>
                    <select name="crop_type" id="crop_type" class="form-control @error('crop_type') is-invalid @enderror" required>
                        <option value="">-- Select a crop --</option>
                        @foreach ($crops as $crop)
                            @php
                                $isSelected = old('crop_type')
                                    ? old('crop_type') == $crop
                                    : $crops->count() === 1;
                            @endphp
                            <option value="{{ $crop }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $crop }}
                            </option>
                        @endforeach
                    </select>
                    @error('crop_type')
                        <span id="crop_type-error" class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="land_id">Land <span class="text-danger">*</span></label>
                    <select name="land_id" id="land_id" class="form-control @error('land_id') is-invalid @enderror" required>
                        <option value="">-- Select a land --</option>
                        @foreach ($lands as $land)
                            @php
                                $isSelected = old('land_id')
                                    ? old('land_id') == $land->id
                                    : $lands->count() === 1;
                            @endphp
                            <option value="{{ $land->id }}" data-min-date="{{ $land->plantation_year ? $land->plantation_year . '-01-01' : '' }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $land->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('land_id')
                        <span id="land_id-error" class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                    <span id="landHint" class="d-none text-warning small">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span id="landHintText"></span>
                    </span>
                </div>
                <div class="form-group mb-3">
                    <label for="buyer_name">Buyer / Business Name <span class="text-danger">*</span></label>
                    <input type="text" name="buyer_name" id="buyer_name" class="form-control @error('buyer_name') is-invalid @enderror" value="{{ old('buyer_name') }}" required>
                    @error('buyer_name')
                        <span id="buyer_name-error" class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="price_per_kg">Selling Price per Kg (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="price_per_kg" id="price_per_kg" class="form-control @error('price_per_kg') is-invalid @enderror" value="{{ old('price_per_kg') }}" required>
                            @error('price_per_kg')
                                <span id="price_per_kg-error" class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="weight_kg">Weight Sold (kg) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="weight_kg" id="weight_kg" class="form-control @error('weight_kg') is-invalid @enderror" value="{{ old('weight_kg') }}" required>
                            @error('weight_kg')
                                <span id="weight_kg-error" class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror
                            <span id="stockHint" class="d-none text-muted small"></span>
                            <span id="overSellHint" class="d-none text-danger small">
                                <i class="fas fa-exclamation-circle"></i>
                                <span id="overSellHintText"></span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <strong>Total Income: ₹<span id="totalIncome">0.00</span></strong>
                </div>

                <div class="form-group mb-3">
                    <label for="date">Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" id="date" class="form-control @error('date') is-invalid @enderror" value="{{ old('date', date('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                    @error('date')
                        <span id="date-error" class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <div class="custom-control custom-checkbox">
                        <input type="hidden" name="deduct_stock" value="0">
<input type="checkbox" name="deduct_stock" id="deduct_stock" class="custom-control-input" value="1" checked>
                        <label class="custom-control-label" for="deduct_stock">Deduct from Current Stock?</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Record Sale
                </button>
                <a href="{{ route('sales.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>

    @push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const priceInput = document.getElementById('price_per_kg');
            const weightInput = document.getElementById('weight_kg');
            const totalDisplay = document.getElementById('totalIncome');
            const cropSelect = document.getElementById('crop_type');
            const landSelect = document.getElementById('land_id');
            const landHint = document.getElementById('landHint');
            const landHintText = document.getElementById('landHintText');
            const buyerNameInput = document.getElementById('buyer_name');
            const cropLands = @json($cropLands);
            const cropLandStock = @json($cropLandStock);
            const cropLandMinDate = @json($cropLandMinDate);
            const dateInput = document.getElementById('date');
            const todayStr = '{{ now()->format('Y-m-d') }}';
            const deductCheckbox = document.getElementById('deduct_stock');
            const stockHint = document.getElementById('stockHint');
            const overSellHint = document.getElementById('overSellHint');
            const overSellHintText = document.getElementById('overSellHintText');
            const submitBtn = document.querySelector('button[type="submit"]');

            // Clear a field's server-side validation error (red border +
            // message) as soon as the user interacts with it, instead of
            // leaving it stuck until the next full page reload.
            function clearFieldError(input) {
                input.classList.remove('is-invalid');
                const errorEl = document.getElementById(input.id + '-error');
                if (errorEl) {
                    errorEl.classList.remove('d-block');
                    errorEl.classList.add('d-none');
                }
            }

            [cropSelect, landSelect, buyerNameInput, priceInput, weightInput, dateInput].forEach(function (input) {
                if (!input) return;
                const eventName = input.tagName === 'SELECT' ? 'change' : 'input';
                input.addEventListener(eventName, function () {
                    clearFieldError(input);
                });

                // A field can already be "filled" on page load — a dropdown
                // pre-selected because it's the only option, or a value
                // restored by browser autofill — without ever firing a
                // change/input event. Clear its stale error now instead of
                // waiting for an event that may never come.
                if (input.value && input.value.toString().trim() !== '') {
                    clearFieldError(input);
                }
            });

            function availableStock() {
                const key = cropSelect.value + '|' + landSelect.value;
                return Object.prototype.hasOwnProperty.call(cropLandStock, key) ? cropLandStock[key] : null;
            }

            function checkStock() {
                const available = availableStock();
                const weight = parseFloat(weightInput.value) || 0;

                if (available === null || !deductCheckbox.checked) {
                    stockHint.classList.add('d-none');
                    overSellHint.classList.add('d-none');
                    submitBtn.disabled = false;
                    return;
                }

                stockHint.textContent = `Available stock: ${available} kg`;
                stockHint.classList.remove('d-none');

                if (weight > available) {
                    overSellHintText.textContent = `Only ${available}kg is available. Reduce the weight or uncheck "Deduct from Current Stock".`;
                    overSellHint.classList.remove('d-none');
                    submitBtn.disabled = true;
                } else {
                    overSellHint.classList.add('d-none');
                    submitBtn.disabled = false;
                }
            }

            function calculateTotal() {
                const price = Math.max(parseFloat(priceInput.value) || 0, 0);
                const weight = Math.max(parseFloat(weightInput.value) || 0, 0);
                totalDisplay.textContent = (price * weight).toFixed(2);
            }

            function updateDateBounds() {
                const selectedOption = landSelect.options[landSelect.selectedIndex];
                const landMinDate = selectedOption ? selectedOption.dataset.minDate : '';

                // The crop can't have been sold before it was first
                // recorded as harvested on this land — combine that with
                // the land's own plantation-year bound and use whichever
                // is more restrictive (later).
                const key = cropSelect.value + '|' + landSelect.value;
                const cropMinDate = Object.prototype.hasOwnProperty.call(cropLandMinDate, key) ? cropLandMinDate[key] : '';

                let minDate = '';
                if (landMinDate && cropMinDate) {
                    minDate = landMinDate > cropMinDate ? landMinDate : cropMinDate;
                } else {
                    minDate = landMinDate || cropMinDate || '';
                }

                if (minDate) {
                    dateInput.min = minDate;
                } else {
                    dateInput.removeAttribute('min');
                }
                dateInput.max = todayStr;

                // If the date already entered falls outside the valid
                // range, clear it rather than leave a silently invalid
                // value sitting in the field.
                if (dateInput.value && ((minDate && dateInput.value < minDate) || dateInput.value > todayStr)) {
                    dateInput.value = '';
                }
            }

            function updateLandOptions() {
                const crop = cropSelect.value;
                const validLandIds = (cropLands[crop] || []).map(String);
                const currentValue = landSelect.value;
                let visibleCount = 0;

                Array.from(landSelect.options).forEach(function (option) {
                    if (option.value === '') {
                        return; // always keep the placeholder
                    }

                    const isValid = validLandIds.length === 0 || validLandIds.includes(option.value);
                    option.hidden = !isValid;

                    if (isValid) {
                        visibleCount++;
                    }
                });

                // If the currently selected land is no longer valid for this
                // crop, clear the selection so an invalid pairing can't submit.
                if (currentValue && !validLandIds.includes(currentValue) && validLandIds.length > 0) {
                    landSelect.value = '';
                }

                if (validLandIds.length === 1) {
                    // Crop only ever recorded on one land — fill it in.
                    landSelect.value = validLandIds[0];
                    landHint.classList.add('d-none');
                    clearFieldError(landSelect);
                } else if (validLandIds.length > 1) {
                    // Crop recorded on more than one land — don't guess.
                    landHintText.textContent = `${crop} is present in more than one land. Please select one.`;
                    landHint.classList.remove('d-none');
                } else {
                    landHint.classList.add('d-none');
                }

                updateDateBounds();
                checkStock();
            }

            priceInput.addEventListener('input', calculateTotal);
            weightInput.addEventListener('input', function () {
                calculateTotal();
                checkStock();
            });
            cropSelect.addEventListener('change', updateLandOptions);
            landSelect.addEventListener('change', function () {
                if (landSelect.value) {
                    landHint.classList.add('d-none');
                }
                updateDateBounds();
                checkStock();
            });
            deductCheckbox.addEventListener('change', checkStock);

            // Run on page load too, e.g. when a crop is pre-selected
            // because it's the user's only recorded crop. Skip forcing a
            // land change if the form is redisplaying after a validation
            // error and the user had already chosen a land — but still
            // filter the dropdown options to match the selected crop.
            const hasOldLandId = @json((bool) old('land_id'));
            updateLandOptions();
            if (hasOldLandId) {
                landSelect.value = '{{ old('land_id') }}';
                clearFieldError(landSelect);
            }
            updateDateBounds();
            checkStock();
        });
    </script>
    @endpush
</x-app-layout>