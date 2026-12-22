<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        $this->call([NeuroPuzzleSeeder::class, NeuroMaterialDemoSeeder::class]);
        if (filled(config('neuro.admin_password'))) {
            $this->call(AdminSeeder::class);
        }
    }
}
