<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        if (env('SUPER_EMAIL') && env('SUPER_PASSWORD'))
            User::firstOrCreate(['email'=>env('SUPER_EMAIL')], ['name'=>'Super Admin','password'=>env('SUPER_PASSWORD'),'role'=>'superadmin']);
    }
}
