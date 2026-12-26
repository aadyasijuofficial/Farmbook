<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Labourer') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('labourers.update', $labourer) }}" method="POST" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group mb-3">
                    <label for="name">Labourer Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $labourer->name) }}">
                    @error('name')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                @php
                    $assignedIds = old('lands_multi', old('lands_single') ? [old('lands_single')] : $labourer->lands->pluck('id')->toArray());
                    $defaultType = old('assignment_type', count($assignedIds) > 1 ? 'multiple' : 'single');
                @endphp

                <div class="form-group mb-3">
                    <label class="d-block">Land Assignment <span class="text-danger">*</span></label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="assignment_type" id="assign_single" value="single" {{ $defaultType == 'single' ? 'checked' : '' }}>
                        <label class="form-check-label" for="assign_single">Single Land</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="assignment_type" id="assign_multiple" value="multiple" {{ $defaultType == 'multiple' ? 'checked' : '' }}>
                        <label class="form-check-label" for="assign_multiple">Multiple Lands</label>
                    </div>
                </div>

                <div class="form-group mb-3" id="single-land-wrapper">
                    <select name="lands_single" id="land_single" class="form-control @error('lands_single') is-invalid @enderror">
                        <option value="">-- Select a land --</option>
                        @foreach ($lands as $land)
                            @php
                                $isSelected = count($assignedIds) > 0
                                    ? $assignedIds[0] == $land->id
                                    : $lands->count() === 1;
                            @endphp
                            <option value="{{ $land->id }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $land->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('lands_single')
                        <span class="text-danger d-block mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3 position-relative" id="multi-land-wrapper" style="display: none;">
                    <button type="button" id="multi-dropdown-btn" class="form-control text-start d-flex justify-content-between align-items-center @error('lands') is-invalid @enderror">
                        <span id="multi-dropdown-label">Select lands</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div id="multi-dropdown-panel" class="border rounded shadow-sm bg-white p-2" style="display: none; position: absolute; z-index: 10; width: 100%; max-height: 220px; overflow-y: auto;">
                        @foreach ($lands as $land)
                            <div class="form-check py-1">
                                <input class="form-check-input land-checkbox" type="checkbox" name="lands_multi[]" value="{{ $land->id }}" id="land_check_{{ $land->id }}" {{ in_array($land->id, $assignedIds) ? 'checked' : '' }} disabled>
                                <label class="form-check-label w-100" for="land_check_{{ $land->id }}">
                                    {{ $land->name }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                @error('lands')
                    <span class="invalid-feedback d-block mb-3">{{ $message }}</span>
                @enderror
                @error('lands_multi')
                    <span class="text-danger d-block mb-3">{{ $message }}</span>
                @enderror

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Labourer
                </button>
                <a href="{{ route('labourers.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>

    <script>
        const singleRadio = document.getElementById('assign_single');
        const multipleRadio = document.getElementById('assign_multiple');
        const singleWrapper = document.getElementById('single-land-wrapper');
        const multiWrapper = document.getElementById('multi-land-wrapper');
        const singleSelect = document.getElementById('land_single');
        const checkboxes = document.querySelectorAll('.land-checkbox');
        const dropdownBtn = document.getElementById('multi-dropdown-btn');
        const dropdownPanel = document.getElementById('multi-dropdown-panel');
        const dropdownLabel = document.getElementById('multi-dropdown-label');
        const nameInput = document.getElementById('name');

        function toggleLandInputs() {
            if (multipleRadio.checked) {
                singleWrapper.style.display = 'none';
                multiWrapper.style.display = 'block';
                singleSelect.disabled = true;
                checkboxes.forEach(cb => cb.disabled = false);
            } else {
                singleWrapper.style.display = 'block';
                multiWrapper.style.display = 'none';
                singleSelect.disabled = false;
                checkboxes.forEach(cb => cb.disabled = true);
                dropdownPanel.style.display = 'none';
            }
        }

        function updateDropdownLabel() {
            const checked = Array.from(checkboxes).filter(cb => cb.checked);
            if (checked.length === 0) {
                dropdownLabel.textContent = 'Select lands';
            } else if (checked.length === 1) {
                dropdownLabel.textContent = checked[0].closest('.form-check').querySelector('label').textContent.trim();
            } else {
                dropdownLabel.textContent = checked.length + ' lands selected';
            }
        }

        dropdownBtn.addEventListener('click', function () {
            dropdownPanel.style.display = dropdownPanel.style.display === 'none' ? 'block' : 'none';
        });

        document.addEventListener('click', function (e) {
            if (!multiWrapper.contains(e.target)) {
                dropdownPanel.style.display = 'none';
            }
        });

        checkboxes.forEach(cb => cb.addEventListener('change', updateDropdownLabel));

        singleRadio.addEventListener('change', toggleLandInputs);
        multipleRadio.addEventListener('change', toggleLandInputs);
        toggleLandInputs();
        updateDropdownLabel();

        document.querySelector('form').addEventListener('submit', function (e) {
            let existingMultiError = document.getElementById('multi-land-client-error');
            if (existingMultiError) existingMultiError.remove();
            let existingSingleError = document.getElementById('single-land-client-error');
            if (existingSingleError) existingSingleError.remove();
            let existingNameError = document.getElementById('name-client-error');
            if (existingNameError) existingNameError.remove();

            let hasError = false;

            if (!nameInput.value.trim()) {
                hasError = true;
                const errorEl = document.createElement('span');
                errorEl.id = 'name-client-error';
                errorEl.className = 'text-danger d-block mb-2';
                errorEl.textContent = 'Please enter a labourer name.';
                nameInput.insertAdjacentElement('afterend', errorEl);
            }

            if (multipleRadio.checked) {
                const checkedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
                if (checkedCount < 2) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.id = 'multi-land-client-error';
                    errorEl.className = 'text-danger d-block mb-3';
                    errorEl.textContent = 'Please select more than one land, or switch to Single Land.';
                    multiWrapper.insertAdjacentElement('afterend', errorEl);
                }
            } else {
                if (!singleSelect.value) {
                    hasError = true;
                    const errorEl = document.createElement('span');
                    errorEl.id = 'single-land-client-error';
                    errorEl.className = 'text-danger d-block mb-3';
                    errorEl.textContent = 'Please select a land.';
                    singleWrapper.insertAdjacentElement('afterend', errorEl);
                }
            }

            if (hasError) {
                e.preventDefault();
            }
        });
    </script>
</x-app-layout>