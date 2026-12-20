@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0"><i class="fa-solid fa-bell"></i> Notifications</h3>
    @if(auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.readAll') }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary" type="submit">Mark all as read</button>
        </form>
    @endif
</div>

<div class="card card-scp">
    <div class="list-group list-group-flush rounded-4">
        @forelse($notifications as $n)
            <a href="{{ route('notifications.open', $n->id) }}" class="list-group-item list-group-item-action py-3">
                <div class="d-flex justify-content-between gap-3">
                    <span class="{{ $n->read_at ? 'text-muted' : 'fw-bold' }}">{{ $n->data['message'] }}</span>
                    @unless($n->read_at)<span class="badge bg-danger align-self-start">New</span>@endunless
                </div>
                <small class="text-muted">{{ $n->created_at->format('d M Y, h:i A') }}</small>
            </a>
        @empty
            <div class="text-center text-muted py-4">You have no notifications yet.</div>
        @endforelse
    </div>
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
