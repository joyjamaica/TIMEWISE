<section class="profile-delete-section">
    <header class="profile-delete-header">
        <h2>{{ __('Close account') }}</h2>
        <p>
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <button type="button" class="profile-delete-button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete account') }}</button>

    <div x-data="{ verificationMethod: @js(session('deletion-code-mode') || session('deletion-code-sent') ? 'code' : old('verification_method', 'password')) }">
        <x-modal
            name="confirm-user-deletion"
            :show="$errors->userDeletion->isNotEmpty() || session('deletion-code-sent')"
            focusable
        >
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    {{ __('Are you sure you want to delete your account?') }}
                </h2>

                <p class="mt-1 text-sm text-gray-600">
                    {{ __('Your account will be recoverable for 30 days after deletion. Confirm with your password or a code sent to your account email.') }}
                </p>

<<<<<<< HEAD
            <p class="mt-1 text-sm text-gray-600">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>
=======
                <div class="mt-6 flex flex-wrap gap-4">
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" value="password" x-model="verificationMethod">
                        <span>{{ __('Use password') }}</span>
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" value="code" x-model="verificationMethod">
                        <span>{{ __('Email me a code') }}</span>
                    </label>
                </div>
>>>>>>> 79ea519 (implemented the delete function for the system)

                <div x-show="verificationMethod === 'password'" x-cloak>
                    <form method="post" action="{{ route('profile.destroy') }}" class="mt-6">
                        @csrf
                        @method('delete')
                        <input type="hidden" name="verification_method" value="password">

                        <x-input-label for="deletion_password" value="{{ __('Password') }}" class="sr-only" />
                        <x-text-input
                            id="deletion_password"
                            name="password"
                            type="password"
                            class="mt-1 block w-3/4"
                            placeholder="{{ __('Password') }}"
                            autocomplete="current-password"
                        />
                        <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />

                        <div class="mt-6 flex justify-end">
                            <x-secondary-button type="button" x-on:click="$dispatch('close')">
                                {{ __('Cancel') }}
                            </x-secondary-button>
                            <x-danger-button class="ml-3">{{ __('Delete Account') }}</x-danger-button>
                        </div>
                    </form>
                </div>

                <div x-show="verificationMethod === 'code'" x-cloak>
                    @if (session('deletion-code-sent'))
                        <p class="mt-4 text-sm text-green-700" role="status">
                            {{ __('A code was sent to :email. It expires in 10 minutes.', ['email' => $user->email]) }}
                        </p>
                    @endif

                    <form method="post" action="{{ route('profile.deletion-code') }}" class="mt-4">
                        @csrf
                        <x-secondary-button type="submit">
                            {{ session('deletion-code-sent') ? __('Send a new code') : __('Send verification code') }}
                        </x-secondary-button>
                    </form>

                    <form method="post" action="{{ route('profile.destroy') }}" class="mt-4">
                        @csrf
                        @method('delete')
                        <input type="hidden" name="verification_method" value="code">

                        <x-input-label for="deletion_verification_code" :value="__('Verification code')" />
                        <x-text-input
                            id="deletion_verification_code"
                            name="verification_code"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            class="mt-1 block w-3/4"
                            :value="old('verification_code')"
                        />
                        <x-input-error :messages="$errors->userDeletion->get('verification_code')" class="mt-2" />

                        <div class="mt-6 flex justify-end">
                            <x-secondary-button type="button" x-on:click="$dispatch('close')">
                                {{ __('Cancel') }}
                            </x-secondary-button>
                            <x-danger-button class="ml-3">{{ __('Delete Account') }}</x-danger-button>
                        </div>
                    </form>
                </div>
            </div>
        </x-modal>
    </div>
</section>
