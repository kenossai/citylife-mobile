<div class="login-page">
    <x-app-header :back="route('home')" title="Sign in" subtitle="Use your City Life member account" />

    <form class="card login-card" wire:submit="signIn">
        @if ($error)<p class="prayer-error" role="alert">{{ $error }}</p>@endif

        <label for="login-email">Email</label>
        <input id="login-email" type="email" wire:model="email" autocomplete="email" inputmode="email" autocapitalize="off" placeholder="you@example.com">
        @error('email')<p class="prayer-error" role="alert">{{ $message }}</p>@enderror

        <label for="login-password">Password</label>
        <input id="login-password" type="password" wire:model="password" autocomplete="current-password" placeholder="Your password">
        @error('password')<p class="prayer-error" role="alert">{{ $message }}</p>@enderror

        <button type="submit" class="prayer-submit" wire:loading.attr="disabled">
            <span wire:loading.remove>Sign in</span>
            <span wire:loading>Signing in…</span>
        </button>

        <button type="button" class="login-link" wire:click="openForgotPassword">Forgot your password?</button>

        <small>Use the same email and password as on the City Life website. Your account is created when you enrol on a course, and the email we send you has a link to set your password. You can still browse and send prayer requests without signing in.</small>
    </form>
</div>
