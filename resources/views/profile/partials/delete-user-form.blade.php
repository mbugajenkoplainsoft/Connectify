<section class="space-y-6">
    <div>
        <p class="text-sm text-y2k-violet/80 font-sans mb-4">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>

        <button type="button" onclick="document.getElementById('delete-modal').showModal()" 
                class="px-6 py-2 bg-red-500/30 text-red-600 hover:bg-red-500/50 font-subheader rounded-y2k border border-red-400/50 transition">
            {{ __('Delete Account') }}
        </button>
    </div>

    <!-- Delete Confirmation Modal -->
    <dialog id="delete-modal" class="p-0 rounded-y2k-lg backdrop:bg-black/50 backdrop:backdrop-blur-sm">
        <div class="card-y2k min-w-96 space-y-6">
            <div>
                <h2 class="text-2xl font-header text-y2k mb-3">
                    {{ __('Delete Account') }}
                </h2>
                <p class="text-sm text-y2k-violet/80 font-sans">
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </p>
            </div>

            <form method="post" action="{{ route('profile.destroy') }}" class="space-y-4">
                @csrf
                @method('delete')

                <div>
                    <label for="delete-password" class="block text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                        {{ __('Password') }}
                    </label>
                    <input id="delete-password" name="password" type="password" 
                           placeholder="{{ __('Enter your password') }}"
                           class="input-y2k @error('password', 'userDeletion') border-red-400 @enderror">
                    @error('password', 'userDeletion')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-3 justify-end pt-4">
                    <button type="button" onclick="document.getElementById('delete-modal').close()" 
                            class="px-6 py-2 bg-y2k-blue/20 text-y2k-blue hover:bg-y2k-blue/40 font-subheader rounded-y2k border border-y2k-blue/40 transition">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-red-500/30 text-red-600 hover:bg-red-500/50 font-subheader rounded-y2k border border-red-400/50 transition">
                        {{ __('Delete Account') }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</section>
