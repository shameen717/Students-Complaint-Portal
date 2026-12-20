{{-- Expects: $selected, $empty. Optional: $class --}}
<select name="department" id="department" class="{{ $class ?? 'form-select' }}">
    <option value="">{{ $empty }}</option>
    <optgroup label="Departments">
        @foreach(config('portal.academic_departments') as $d)
            <option value="{{ $d }}" @selected($selected===$d)>{{ $d }}</option>
        @endforeach
    </optgroup>
    <optgroup label="Offices">
        @foreach(config('portal.offices') as $d)
            <option value="{{ $d }}" @selected($selected===$d)>{{ $d }}</option>
        @endforeach
    </optgroup>
</select>
