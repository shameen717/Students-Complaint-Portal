@extends('layouts.app')
@section('title', 'Staff Accounts')

@section('content')
<h3 class="mb-3"><i class="fa-solid fa-users-gear"></i> Staff Accounts</h3>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-scp">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead class="table-light">
                        <tr><th>Name</th><th>Role</th><th>Department</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($staff as $member)
                            <tr>
                                <td>{{ $member->name }}<div class="small text-muted">{{ $member->email }}</div></td>
                                <td>{{ $member->roleLabel() }}</td>
                                <td>{{ $member->department ?? '—' }}</td>
                                <td class="text-end">
                                    @unless($member->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" onsubmit="return confirm('Remove this staff account?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <ul class="small text-muted mt-3">
            <li><strong>Administrator:</strong> full access, including assigning, deleting and staff accounts.</li>
            <li><strong>Complaint Officer:</strong> sees all complaints, updates status and views reports.</li>
            <li><strong>Department Head:</strong> sees and updates only complaints of their department or assigned to them.</li>
        </ul>
    </div>

    <div class="col-lg-5">
        <div class="card card-scp p-4">
            <h5 class="mb-3">Add Staff</h5>
            <form method="POST" action="{{ route('admin.staff.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="name">Full Name</label>
                    <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="role">Role</label>
                    <select name="role" id="role" class="form-select" required>
                        @foreach(config('portal.staff_roles') as $val => $label)
                            <option value="{{ $val }}" @selected(old('role', 'officer')==$val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="department">Department (required for a department head)</label>
                    @include('partials.department-select', ['selected' => old('department'), 'empty' => '-- None --'])
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">Confirm Password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>
                <button class="btn-scp w-100" type="submit">Create Account</button>
            </form>
        </div>
    </div>
</div>
@endsection
