<form action="{{ route('student.registrations.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-2">
    <div>
        <label for="registration-semester" class="form-label small fw-semibold mb-1">Học kỳ đăng ký</label>
        <select id="registration-semester" name="semester" class="form-select">
            @foreach($semesterOptions as $option)
                <option value="{{ $option->code }}" @selected($selectedSemester?->id === $option->id)>{{ $option->code }} · {{ $option->name }}@if($option->start_date) · {{ $option->start_date->format('m/Y') }}@endif</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-primary" type="submit">Xem học kỳ</button>
</form>
