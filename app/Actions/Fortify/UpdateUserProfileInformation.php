<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'education' => ['nullable', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'current_password' => [Rule::requiredIf(fn () => ($input['email'] ?? $user->email) !== $user->email), 'nullable', 'current_password:web'],
        ])->validate();

        if ($input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $input);
        } else {
            DB::transaction(function () use ($user, $input): void {
                $user->person()->update([
                    'full_name' => $input['full_name'], 'phone' => $input['phone'] ?? null,
                    'address' => $input['address'] ?? null, 'education' => $input['education'] ?? null,
                ]);
                $user->forceFill(['email' => $input['email']])->save();
            });
        }
        request()->session()->regenerate();
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        DB::transaction(function () use ($user, $input): void {
            $user->forceFill(['email' => $input['email'], 'email_verified_at' => null])->save();
            $user->person()->update([
                'full_name' => $input['full_name'], 'phone' => $input['phone'] ?? null,
                'address' => $input['address'] ?? null, 'education' => $input['education'] ?? null,
            ]);
        });
        $user->sendEmailVerificationNotification();
    }
}
