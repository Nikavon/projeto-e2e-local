<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\FamilyValidationRules;
use App\Contracts\CreatesNewFamilies;
use App\Contracts\DeletesFamilies;
use App\Contracts\EditsFamilies;
use App\Contracts\GetsFamilyMembers;
use App\Contracts\JoinsFamilies;
use App\Contracts\VinculateUsersToFamilies;
use App\Models\Family;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Override;

class ManageFamily implements CreatesNewFamilies, DeletesFamilies, EditsFamilies, GetsFamilyMembers, JoinsFamilies, VinculateUsersToFamilies
{
    use FamilyValidationRules;

    #[Override]
    public function createNewFamily(array $input)
    {
        Validator::make($input, $this->familyRules())->validate();

        return Family::create([
            'name' => $input['name'],
            'invite_code' => $input['invite_code'],
        ]);
    }

    #[Override]
    public function editFamily(array $input): Family
    {
        Validator::make($input, $this->familyRules())->validate();

        $family = Family::findOrFail($input['id']);

        $family->update([
            'name' => $input['name'],
            'invite_code' => $input['invite_code'],
        ]);

        return $family;
    }

    #[Override]
    public function getFamilyMembers(Family $family): Collection
    {
        return $family->users;
    }

    #[Override]
    public function joinFamilyByInviteCode(User $user, string $invite_code): Family
    {
        $family = Family::where('invite_code', $invite_code)->firstOrFail();

        $this->attachUserToFamily($user, $family);

        return $family;
    }

    #[Override]
    public function deleteFamily(Family $family): void
    {
        $family->delete();
    }

    #[Override]
    public function attachUserToFamily(User $user, Family $family): void
    {
        $user->families()->attach($family->id);
    }

    #[Override]
    public function detachUserFromFamily(User $user, Family $family): void
    {
        $user->families()->detach($family->id);
    }
}
