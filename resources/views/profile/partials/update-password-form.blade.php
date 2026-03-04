<section>
    <form method="post" action="{{ route('password.update') }}" class="space-y-6">
        @csrf
        @method('put')

        <!-- Current Password -->
        <div>
            <label for="update_password_current_password" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                {{ __('Current Password') }}
            </label>
            <input id="update_password_current_password" name="current_password" type="password" 
                   autocomplete="current-password"
                   class="input-y2k @error('current_password', 'updatePassword') border-red-400 @enderror">
            @error('current_password', 'updatePassword')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <!-- New Password -->
        <div>
            <label for="update_password_password" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                {{ __('New Password') }}
            </label>
            <input id="update_password_password" name="password" type="password" 
                   autocomplete="new-password"
                   class="input-y2k @error('password', 'updatePassword') border-red-400 @enderror">
            @error('password', 'updatePassword')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                {{ __('Confirm Password') }}
            </label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" 
                   autocomplete="new-password"
                   class="input-y2k @error('password_confirmation', 'updatePassword') border-red-400 @enderror">
            @error('password_confirmation', 'updatePassword')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-4 pt-4">
            <button type="submit" class="btn-gradient px-6 py-2">
                {{ __('Update Password') }}
            </button>

            @if (session('status') === 'password-updated')
                <p class="text-sm text-emerald-600 font-subheader animate-fade-in">
                    ✓ {{ __('Password updated successfully.') }}
                </p>
            @endif
        </div>
    </form>
</section>
