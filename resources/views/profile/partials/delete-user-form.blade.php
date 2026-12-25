<section>
    <header>
        <h2 class="h4 fw-bold">{{ __('Delete Account') }}</h2>
        <p class="text-muted">{{ __('Deleting your account is permanent and cannot be undone.') }}</p>
    </header>

    <button type="button" class="btn btn-outline-danger btn-round" data-bs-toggle="collapse" data-bs-target="#confirm-user-deletion"
            aria-controls="confirm-user-deletion" aria-expanded="{{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }}">
        {{ __('Delete Account') }}
    </button>

    <div id="confirm-user-deletion" class="collapse {{ $errors->userDeletion->isNotEmpty() ? 'show' : '' }}">
        <form method="post" action="{{ route('profile.destroy') }}" class="mt-4">
            @csrf
            @method('delete')

            <x-input-label for="password" :value="__('Enter your password to confirm')" />
            <div class="row g-3">
                <div class="col-md-6"><x-text-input id="password" name="password" type="password" autocomplete="current-password" /></div>
                <div class="col-md-auto"><x-danger-button class="h-100">{{ __('Delete permanently') }}</x-danger-button></div>
            </div>
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
        </form>
    </div>
</section>
