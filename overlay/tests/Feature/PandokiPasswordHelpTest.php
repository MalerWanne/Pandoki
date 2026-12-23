<?php
namespace Tests\Feature;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PandokiPasswordHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_help_is_opt_in():void
    {
        config(['pandoki_auth.password_reset_enabled'=>false]);
        $this->get('/login')->assertOk()->assertSee('Passwort anzeigen')->assertDontSee('Passwort vergessen?');
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_registration_accepts_eight_characters():void
    {
        $u=app(CreateNewUser::class)->create(['name'=>'EightPanda','email'=>'eight@example.test','password'=>'A8panda!','password_confirmation'=>'A8panda!']);
        $this->assertTrue(Hash::check('A8panda!',$u->password));
    }

    public function test_email_and_username_requests_have_generic_confirmation():void
    {
        config(['pandoki_auth.password_reset_enabled'=>true]);
        Notification::fake();
        $u=User::factory()->create(['name'=>'ResetPanda','email'=>'reset@example.test']);
        $this->get('/login')->assertSee('Passwort vergessen?');
        $this->get('/forgot-password')->assertOk();
        $response=$this->from('/forgot-password')->post('/forgot-password',['identifier'=>'RESETpanda'])->assertRedirect('/forgot-password');
        $message=session('password_status');
        $this->assertNotEmpty($message);
        Notification::assertSentTo($u,ResetPassword::class);
        $this->from('/forgot-password')->post('/forgot-password',['identifier'=>'NotARealPanda'])->assertRedirect('/forgot-password')->assertSessionHas('password_status',$message);
    }

    public function test_token_updates_password_once_and_rejects_short_password():void
    {
        config(['pandoki_auth.password_reset_enabled'=>true]);
        $u=User::factory()->create(['name'=>'ResetPanda']);
        $token=Password::broker('users')->createToken($u);
        $payload=['email'=>$u->email,'token'=>$token,'password'=>'A8panda!','password_confirmation'=>'A8panda!'];
        $this->from('/reset-password/'.$token)->post('/reset-password',array_replace($payload,['password'=>'short77','password_confirmation'=>'short77']))->assertSessionHasErrors('password');
        $this->post('/reset-password',$payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('A8panda!',$u->fresh()->password));
        $this->post('/reset-password',$payload)->assertSessionHasErrors('email');
    }
}
