<x-app-layout title="My Account" subtitle="Update your details and password.">
    <div class="row g-4">
        <div class="col-lg-6"><div class="lux-card p-4 p-md-5 h-100">@include('profile.partials.update-profile-information-form')</div></div>
        <div class="col-lg-6"><div class="lux-card p-4 p-md-5 h-100">@include('profile.partials.update-password-form')</div></div>
        <div class="col-12"><div class="lux-card p-4 p-md-5">@include('profile.partials.delete-user-form')</div></div>
    </div>
</x-app-layout>
