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

    public function test_account_is_locked_after_six_failed_attempts(): void
    {
        $password = 'feature-test-password';
        $user = User::factory()->create(['password' => Hash::make($password)]);

        for ($i = 1; $i <= 5; $i++) {
            $this->from(route('login.show'))->post(route('login'), [
                'email' => $user->email,
                'password' => 'feature-test-invalid-password',
            ])->assertRedirect(route('login.show'));
        }
        $this->assertSame(5, $user->fresh()->error_count);
        $this->assertSame(0, $user->fresh()->locked_flg);

        // 6回目の失敗でロックされる
        $this->from(route('login.show'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'feature-test-invalid-password',
        ])->assertRedirect(route('login.show'))->assertSessionHasErrors('danger');
        $this->assertSame(1, $user->fresh()->locked_flg);

        // ロック後は正しいパスワードでもログインできない
        $this->from(route('login.show'))->post(route('login'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('login.show'))->assertSessionHasErrors('danger');
        $this->assertGuest();
    }

    public function test_successful_login_resets_the_error_count(): void
    {
        $password = 'feature-test-password';
        $user = User::factory()->create([
            'password' => Hash::make($password),
            'error_count' => 3,
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('home'));

        $this->assertSame(0, $user->fresh()->error_count);
    }

    public function test_unknown_email_gets_the_same_error_without_creating_state(): void
    {
        $this->from(route('login.show'))->post(route('login'), [
            'email' => 'nobody@example.com',
            'password' => 'feature-test-invalid-password',
        ])->assertRedirect(route('login.show'))->assertSessionHasErrors('danger');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }
}
