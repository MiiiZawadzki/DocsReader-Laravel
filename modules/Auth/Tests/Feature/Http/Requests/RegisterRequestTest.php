<?php

namespace Modules\Auth\Tests\Feature\Http\Requests;

use Illuminate\Support\Facades\Validator;
use Modules\Auth\Http\Requests\RegisterRequest;
use Modules\User\Models\User;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\FeatureTestCase;

#[CoversClass(RegisterRequest::class)]
#[Group('feature')]
#[Group('Auth')]
class RegisterRequestTest extends FeatureTestCase
{
    public function test_request_should_not_pass_authorization_when_user_is_logged(): void
    {
        $this->makeUser();
        $user = User::where('email', 'john.doe@example.com')->firstOrFail();

        $this->actingAs($user);
        $this->assertAuthenticated();

        $request = new RegisterRequest([
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $this->assertFalse($request->authorize());
    }

    public function test_request_should_pass_authorization_when_user_is_not_logged(): void
    {
        $requestData = [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $request = new RegisterRequest($requestData);

        $this->assertTrue($request->authorize());
    }

    public function test_request_should_pass_rules_validation(): void
    {
        $requestData = [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $request = new RegisterRequest();
        $validator = Validator::make($requestData, $request->rules());

        $this->assertTrue($validator->passes());
    }

    public function test_request_should_not_pass_authorization_when_no_name(): void
    {
        $requestData = [
            'email' => 'john.doe@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $request = new RegisterRequest();
        $validator = Validator::make($requestData, $request->rules());

        $this->assertFalse($validator->passes());
    }

    public function test_request_should_not_pass_authorization_when_no_email(): void
    {
        $requestData = [
            'name' => 'John Doe',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $request = new RegisterRequest();
        $validator = Validator::make($requestData, $request->rules());

        $this->assertFalse($validator->passes());
    }

    public function test_request_should_not_pass_authorization_when_no_password(): void
    {
        $requestData = [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $request = new RegisterRequest();
        $validator = Validator::make($requestData, $request->rules());

        $this->assertFalse($validator->passes());
    }

    public function test_request_should_not_pass_authorization_when_no_password_confirm(): void
    {
        $requestData = [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => 'SecurePassword123!',
        ];

        $request = new RegisterRequest();
        $validator = Validator::make($requestData, $request->rules());

        $this->assertFalse($validator->passes());
    }

    public function test_password_must_have_at_least_eight_characters(): void
    {
        foreach (['Short1!' => false, 'Longer1!' => true] as $password => $expected) {
            $validator = Validator::make([
                'name' => 'John Doe',
                'email' => 'john.doe@example.com',
                'password' => $password,
                'password_confirmation' => $password,
            ], (new RegisterRequest())->rules());

            $this->assertSame($expected, $validator->passes());
        }
    }

    public function test_request_should_not_pass_authorization_when_empty_data(): void
    {
        $requestData = [
        ];

        $request = new RegisterRequest();
        $validator = Validator::make($requestData, $request->rules());

        $this->assertFalse($validator->passes());
    }
}
