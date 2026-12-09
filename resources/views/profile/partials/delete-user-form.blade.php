<section class="space-y-4">
    <div class="p-4 bg-rose-500/10 border border-rose-500/20 rounded-lg">
        <p class="text-sm text-slate-700 dark:text-slate-300">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please ensure you have saved any necessary information.') }}
        </p>
    </div>

    <div>
        <x-button
            type="button"
            variant="danger"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        >
            {{ __('Delete Account') }}
        </x-button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable title="Confirm Account Deletion">
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 space-y-4 text-left">
            @csrf
            @method('delete')

            <div class="p-3 bg-rose-500/10 border border-rose-500/20 rounded-lg">
                <p class="text-sm text-rose-300 font-medium">
                    {{ __('Are you sure you want to permanently delete your account?') }}
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    {{ __('Please enter your current password below to confirm this action.') }}
                </p>
            </div>

            <div>
                <label for="delete_account_password" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                    {{ __('Password') }} <span class="text-rose-500">*</span>
                </label>
                <input
                    id="delete_account_password"
                    name="password"
                    type="password"
                    class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-rose-500 focus:border-rose-500 block p-2.5 sm:text-sm placeholder-slate-500 transition-colors"
                    placeholder="{{ __('Enter your current password') }}"
                    required
                />
                @if($errors->userDeletion->get('password'))
                    <p class="mt-1 text-sm text-rose-500">{{ $errors->userDeletion->first('password') }}</p>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700/50">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-user-deletion')">
                    {{ __('Cancel') }}
                </x-button>

                <x-button type="submit" variant="danger">
                    {{ __('Confirm Deletion') }}
                </x-button>
            </div>
        </form>
    </x-modal>
</section>
