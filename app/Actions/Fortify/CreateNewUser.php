<?php

namespace App\Actions\Fortify;

use App\Models\Organization;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $key = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan pendaftaran. Coba lagi nanti.']);
        }
        RateLimiter::hit($key, 3600);

        Validator::make($input, [
            'full_name' => ['required', 'string', 'max:255'],
            'body' => ['required', Rule::in(['IPNU', 'IPPNU'])],
            'organization_id' => ['required', Rule::exists(Organization::class, 'id')->where(fn ($query) => $query->where('body', $input['body'] ?? ''))],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => [...$this->passwordRules(), 'different:email'],
        ])->validate();

        return DB::transaction(function () use ($input) {
            $person = Person::create([
                'full_name' => $input['full_name'],
                'personal_email' => $input['email'],
            ]);

            $user = User::create([
                'person_id' => $person->id,
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
                'status' => 'pending',
            ]);

            $user->organizationAccess()->create([
                'organization_id' => $input['organization_id'],
                'role' => 'MEMBER',
                'is_active' => false,
            ]);

            return $user;
        });
    }
}
