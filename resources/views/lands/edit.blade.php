<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Land') }}
        </h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('lands.update', $land) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group mb-3">
                    <label for="name">Land Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $land->name) }}">
                    @error('name')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="location">Location <span class="text-danger">*</span></label>
                    <input type="text" name="location" id="location" class="form-control @error('location') is-invalid @enderror" value="{{ old('location', $land->location) }}" placeholder="e.g. Munnar, Kerala">
                    <small class="form-text text-muted">Used to show the current weather for this land on your dashboard.</small>
                    @error('location')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="plantation_year">Plantation Year <span class="text-danger">*</span></label>
                    <input type="number" name="plantation_year" id="plantation_year" class="form-control @error('plantation_year') is-invalid @enderror" value="{{ old('plantation_year', $land->plantation_year) }}" min="1900" max="{{ date('Y') }}">
                    <small class="form-text text-muted">Age-based calculations (e.g. crop age) will be worked out from the year you enter here.</small>
                    @error('plantation_year')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Land
                </button>
                <a href="{{ route('lands.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</x-app-layout>