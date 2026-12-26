<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_protects_the_home_screen_and_logout_ends_the_session(): void
    {
        $password = 'feature-test-password';
        $user = User::factory()->create(['password' => Hash::make($password)]);

        $this->get(route('home'))->assertRedirect(route('login.show'));
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login.show'));
        $this->assertGuest();
        $this->get(route('home'))->assertRedirect(route('login.show'));
    }

    public function test_invalid_credentials_leave_the_user_unauthenticated(): void
    {
        $user = User::factory()->create(['password' => Hash::make('feature-test-password')]);

        $this->from(route('login.show'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'feature-test-invalid-password',
        ])->assertRedirect(route('login.show'))->assertSessionHasErrors('danger');

        $this->assertGuest();
        $this->assertSame(1, $user->fresh()->error_count);
    }
}
