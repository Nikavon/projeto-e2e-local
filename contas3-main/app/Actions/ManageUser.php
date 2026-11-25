<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Contracts\CreatesNewUsers;
use App\Contracts\DeletesUsers;
use App\Contracts\EditsUsers;
use App\Contracts\SyncUsersAsAdmins;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers as FortifyCreatesNewUsers;
use Laravel\Fortify\Contracts\ResetsUserPasswords as FortifyResetsUserPasswords;
use Override;

class ManageUser implements CreatesNewUsers, DeletesUsers, EditsUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    #[Override]
    public function createUser(array $input): User
    {
        return app(FortifyCreatesNewUsers::class)->create($input);
    }

    #[Override]
    public function deleteUser(User $user): void
    {
        $user->delete();
    }

    #[Override]
    public function editUser(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'id' => ['required', 'integer', 'exists:users,id'],
            'email' => ['nullable'], // disable to check after retrieve the user
            'password' => ($input['password']) ? $this->passwordRules() : ['nullable', 'string'],
        ])->validate();

        $user = User::findOrFail($input['id']);

        Validator::make($input, [
            'email' => ($user->email !== $input['email']) ? $this->emailRules() : ['required', 'string', 'email', 'max:255'],
        ])->validate();

        $user->update([
            'name' => $input['name'],
            'email' => $input['email'],
        ]);

        if ($input['is_admin']) {
            app(SyncUsersAsAdmins::class)->setAsAdmin($user);
        } else {
            app(SyncUsersAsAdmins::class)->revokeAdmin($user);
        }

        if ($input['password']) {
            app(FortifyResetsUserPasswords::class)->reset($user, $input);
        }

        $user->refresh();

        return $user;
    }
}
