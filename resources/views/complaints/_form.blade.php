{{-- Fields shared by the submit and edit pages. Expects $complaint. --}}
@php
    $departments = config('complaints.departments');
    $department = old('department', $complaint->department);
    $category = old('category', $complaint->category);
    $priority = old('priority', $complaint->priority ?? 'Normal');
    $maxKb = config('complaints.attachment_max_kb');
@endphp

@if($errors->any())
    <div class="col-12">
        <div class="alert alert-danger mb-0">
            <strong>Please fix:</strong>
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            @if($errors->any() && ! $errors->has('attachment'))
                <small>If you had chosen a file, please choose it again.</small>
            @endif
        </div>
    </div>
@endif

<div class="col-md-6"><label class="form-label" for="student_name">Student Name</label><input id="student_name" name="student_name" value="{{ old('student_name', $complaint->student_name) }}" class="form-control lux-input" maxlength="100" required></div>
<div class="col-md-6"><label class="form-label" for="roll_no">Roll Number</label><input id="roll_no" name="roll_no" value="{{ old('roll_no', $complaint->roll_no) }}" class="form-control lux-input" maxlength="50" required></div>
<div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $complaint->email) }}" class="form-control lux-input"></div>
<div class="col-md-6"><label class="form-label" for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $complaint->phone) }}" class="form-control lux-input" maxlength="30"></div>

<div class="col-md-6">
    <label class="form-label" for="department">Department</label>
    <select id="department" name="department" class="form-select lux-input" required>
        <option value="">Select Department</option>
        @if($complaint->department && ! in_array($complaint->department, Arr::flatten($departments), true))
            <option value="{{ $complaint->department }}" @selected($department === $complaint->department)>{{ $complaint->department }}</option>
        @endif
        @foreach($departments as $group => $names)
            <optgroup label="{{ $group }}">
                @foreach($names as $name)
                    <option value="{{ $name }}" @selected($department === $name)>{{ $name }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
</div>
<div class="col-md-6"><label class="form-label" for="semester">Semester</label><input id="semester" name="semester" value="{{ old('semester', $complaint->semester) }}" class="form-control lux-input" maxlength="50"></div>

<div class="col-md-6">
    <label class="form-label" for="category">Category</label>
    <select id="category" name="category" class="form-select lux-input" required>
        <option value="">Select Category</option>
        @foreach(config('complaints.categories') as $name)
            <option value="{{ $name }}" @selected($category === $name)>{{ $name }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-6">
    <label class="form-label" for="priority">Priority</label>
    <select id="priority" name="priority" class="form-select lux-input" required>
        @foreach(config('complaints.priorities') as $name)
            <option value="{{ $name }}" @selected($priority === $name)>{{ $name }}</option>
        @endforeach
    </select>
</div>

<div class="col-12" id="category-other-box" @if($category !== 'Other') hidden @endif>
    <label class="form-label" for="category_other">Please write what the "Other" category is</label>
    <input id="category_other" name="category_other" value="{{ old('category_other', $complaint->category_other) }}" class="form-control lux-input" maxlength="150" placeholder="For example: hostel mess, scholarship, transport" @required($category === 'Other')>
</div>

<div class="col-12"><label class="form-label" for="subject">Subject</label><input id="subject" name="subject" value="{{ old('subject', $complaint->subject) }}" class="form-control lux-input" maxlength="150" required></div>
<div class="col-12"><label class="form-label" for="description">Description</label><textarea id="description" name="description" rows="6" class="form-control lux-input" minlength="10" required>{{ old('description', $complaint->description) }}</textarea></div>

<div class="col-12">
    <label class="form-label" for="attachment">{{ $complaint->attachment_path ? 'Replace Attachment' : 'Attach Image or Document' }} <span class="fw-normal text-muted">(optional)</span></label>
    @if($complaint->attachment_path)
        <div class="mb-2">
            <i class="bi bi-paperclip"></i> Current file: <a class="lux-link" href="{{ route('complaints.attachment', $complaint) }}" target="_blank" rel="noopener">{{ $complaint->attachment_name }}</a>
            <label class="ms-3"><input type="checkbox" class="form-check-input" name="remove_attachment" value="1" @checked(old('remove_attachment'))> Remove this file</label>
        </div>
    @endif
    <input id="attachment" name="attachment" type="file" class="form-control lux-input" data-max-kb="{{ $maxKb }}" accept="{{ collect(config('complaints.attachment_types'))->map(fn ($type) => '.'.$type)->implode(',') }}">
    <div class="form-text">JPG, PNG, PDF or Word file, up to {{ $maxKb / 1024 }} MB.</div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var category = document.getElementById('category');
        var otherBox = document.getElementById('category-other-box');
        var other = document.getElementById('category_other');
        function toggleOther() {
            var isOther = category.value === 'Other';
            otherBox.hidden = !isOther;
            other.required = isOther;
        }
        category.addEventListener('change', toggleOther);
        toggleOther();

        var file = document.getElementById('attachment');
        file.addEventListener('change', function () {
            var tooBig = file.files[0] && file.files[0].size > file.dataset.maxKb * 1024;
            file.setCustomValidity(tooBig ? 'This file is too large. The limit is ' + file.dataset.maxKb / 1024 + ' MB.' : '');
            file.reportValidity();
        });
    });
</script>
