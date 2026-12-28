<?php

namespace Modules\User\Tests\Feature\Http;

use Illuminate\Support\Facades\Hash;
use Modules\User\Models\User;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\FeatureTestCase;

#[Group('feature')]
#[Group('User')]
class UpdatePasswordTest extends FeatureTestCase
{
    private const CURRENT_PASSWORD = 'SecurePassword123!';

    public function test_password_shorter_than_eight_characters_is_rejected(): void
    {
        $user = $this->loginUser();

        $this->changePassword('Short1!')
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check(self::CURRENT_PASSWORD, $user->refresh()->getAuthPassword()));
    }

    public function test_password_with_eight_characters_is_accepted(): void
    {
        $user = $this->loginUser();

        $this->changePassword('Longer1!')->assertStatus(200);

        $this->assertTrue(Hash::check('Longer1!', $user->refresh()->getAuthPassword()));
    }

    private function changePassword(string $password)
    {
        return $this->postJson('/api/settings/user/password', [
            'password' => $password,
            'password_verification' => self::CURRENT_PASSWORD,
        ]);
    }

    private function loginUser(): User
    {
        $user = User::findOrFail($this->makeUser()->getId());
        $this->actingAs($user);

        return $user;
    }
}
