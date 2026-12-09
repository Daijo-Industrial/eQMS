<section>
    <p class="text-sm text-slate-500 dark:text-slate-400 mb-6">
        {{ __('Ensure your account is using a long, random password to stay secure.') }}
    </p>

    <form method="post" action="{{ route('password.update') }}" class="space-y-6">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                {{ __('Current Password') }} <span class="text-rose-500">*</span>
            </label>
            <input 
                id="update_password_current_password" 
                name="current_password" 
                type="password" 
                class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 sm:text-sm placeholder-slate-500 transition-colors" 
                autocomplete="current-password" 
            />
            @if($errors->updatePassword->get('current_password'))
                <p class="mt-1 text-sm text-rose-500">{{ $errors->updatePassword->first('current_password') }}</p>
            @endif
        </div>

        <div>
            <label for="update_password_password" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                {{ __('New Password') }} <span class="text-rose-500">*</span>
            </label>
            <input 
                id="update_password_password" 
                name="password" 
                type="password" 
                class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 sm:text-sm placeholder-slate-500 transition-colors" 
                autocomplete="new-password" 
            />
            @if($errors->updatePassword->get('password'))
                <p class="mt-1 text-sm text-rose-500">{{ $errors->updatePassword->first('password') }}</p>
            @endif
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                {{ __('Confirm Password') }} <span class="text-rose-500">*</span>
            </label>
            <input 
                id="update_password_password_confirmation" 
                name="password_confirmation" 
                type="password" 
                class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 sm:text-sm placeholder-slate-500 transition-colors" 
                autocomplete="new-password" 
            />
            @if($errors->updatePassword->get('password_confirmation'))
                <p class="mt-1 text-sm text-rose-500">{{ $errors->updatePassword->first('password_confirmation') }}</p>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <x-button type="submit" variant="primary">
                {{ __('Update Password') }}
            </x-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-sm font-medium text-emerald-600 dark:text-emerald-400 flex items-center gap-1"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    {{ __('Saved.') }}
                </p>
            @endif
        </div>
    </form>
</section>
