<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-6">
        @csrf
        @method('patch')

        <!-- First Name Field -->
        <div>
            <label for="fname" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                {{ __('First Name') }}
            </label>
            <input id="fname" name="fname" type="text"
                   value="{{ old('fname', $user->fname) }}"
                   required autofocus autocomplete="given-name"
                   class="input-y2k @error('fname') border-red-400 @enderror">
            @error('fname')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <!-- Last Name Field -->
        <div>
            <label for="lname" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                {{ __('Last Name') }}
            </label>
            <input id="lname" name="lname" type="text"
                   value="{{ old('lname', $user->lname) }}"
                   autocomplete="family-name"
                   class="input-y2k @error('lname') border-red-400 @enderror">
            @error('lname')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <!-- Email Field -->
        <div>
            <label for="email" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                {{ __('Email') }}
            </label>
            <input id="email" name="email" type="email" 
                   value="{{ old('email', $user->email) }}"
                   required autocomplete="username"
                   class="input-y2k @error('email') border-red-400 @enderror">
            @error('email')
                <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-4 p-4 bg-amber-300/20 rounded-y2k border border-amber-300/40">
                    <p class="text-sm text-y2k-violet-dark font-sans">
                        {{ __('Your email address is unverified.') }}
                        <button form="send-verification" type="button" class="text-y2k-pink hover:text-y2k font-subheader underline cursor-pointer">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-emerald-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-4 pt-4">
            <button type="submit" class="btn-gradient px-6 py-2">
                {{ __('Save Changes') }}
            </button>

            @if (session('status') === 'profile-updated')
                <p class="text-sm text-emerald-600 font-subheader animate-fade-in">
                    ✓ {{ __('Saved successfully.') }}
                </p>
            @endif
        </div>
    </form>
</section>
