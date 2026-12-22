<?php
namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NeuroAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_login_and_keeps_existing_password(): void
    {
        config(['neuro.admin_email'=>'admin@example.test','neuro.admin_password'=>'Test-Password-123']);
        $this->seed(AdminSeeder::class);
        $admin=User::where('email','admin@example.test')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('Test-Password-123',$admin->password));
        config(['neuro.admin_password'=>'Different-Password-456']);
        $this->seed(AdminSeeder::class);
        $this->assertSame($admin->password,$admin->fresh()->password);
        $this->assertDatabaseCount('users',1);
        $this->post(route('admin.authenticate'),['email'=>$admin->email,'password'=>'Test-Password-123'])->assertRedirect(route('admin.index'));
    }

    public function test_seeder_refuses_to_promote_existing_regular_user(): void
    {
        $user=User::factory()->create();
        config(['neuro.admin_email'=>$user->email,'neuro.admin_password'=>'Test-Password-123']);
        $this->expectException(\RuntimeException::class);
        $this->seed(AdminSeeder::class);
    }
}
