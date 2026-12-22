<?php
namespace Tests\Feature;
use App\Models\{Level, Puzzle, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class NeuroAdminTest extends TestCase {
    use RefreshDatabase;
    private function admin(): User { $user=User::factory()->create(); $user->forceFill(['is_admin'=>true])->save(); return $user; }
    public function test_guest_and_non_admin_cannot_manage_content(): void {
        $this->get(route('admin.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.levels.store'),[])->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.index'))->assertForbidden();
        $this->post(route('admin.puzzles.store'),[])->assertForbidden();
    }
    public function test_admin_login_and_logout(): void {
        $user=$this->admin();
        $this->post(route('admin.authenticate'),['email'=>$user->email,'password'=>'password'])->assertRedirect(route('admin.index'));
        $this->get(route('admin.index'))->assertOk();
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
    public function test_level_and_object_can_be_added_and_deactivated(): void {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $data=['name'=>'Level 2','theme'=>'Buah','order_number'=>2,'is_active'=>1,'description'=>'Belajar buah'];
        $this->post(route('admin.levels.store'),$data)->assertRedirect(route('admin.index'));
        $this->post(route('admin.levels.store'),$data)->assertSessionHasErrors('order_number');
        $level=Level::sole();
        $input=['level_id'=>$level->id,'name'=>'Apel','activity'=>'Dipetik','grid_size'=>3,'jigsaw_size'=>3,'is_active'=>1,'explanation'=>'Apel adalah buah.'];
        // Real bundled JPEG, not GD-generated fake (no GD requirement).
        $image=new UploadedFile(public_path('images/puzzle/kucing.jpg'),'demo.jpg','image/jpeg',null,true);
        $this->post(route('admin.puzzles.store'),$input+['image'=>$image])->assertRedirect(route('admin.index'));
        $puzzle=Puzzle::sole();
        Storage::disk('public')->assertExists(substr($puzzle->image_path,8));
        $this->assertSame('Apel adalah buah.',$puzzle->material->explanation);
        $this->assertSame('Dipetik',$puzzle->activity);
        $this->put(route('admin.puzzles.update',$puzzle),array_replace($input,['is_active'=>0,'activity'=>'Dipotong']))->assertRedirect(route('admin.index'));
        $this->assertFalse($puzzle->fresh()->is_active);
        $this->assertSame('Dipotong',$puzzle->fresh()->activity);
        $this->assertDatabaseCount('puzzles',1);
    }
    public function test_upload_and_size_validation(): void {
        $this->actingAs($this->admin());
        $level=Level::create(['name'=>'Level 1','theme'=>'Hewan','order_number'=>1]);
        $this->post(route('admin.puzzles.store'),['level_id'=>$level->id,'name'=>'Kucing','grid_size'=>9,'jigsaw_size'=>3,'is_active'=>1,'explanation'=>'Teks','image'=>UploadedFile::fake()->create('bad.php',1,'text/plain')])->assertSessionHasErrors(['image','grid_size']);
        $this->assertDatabaseCount('puzzles',0);
    }
}
