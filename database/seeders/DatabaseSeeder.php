<?php

namespace Database\Seeders;

use App\Services\ContentCache;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Full demo install: roles & users, categories, 100+ posts and every module.
     * Remove demo content before going live (see README → "Going live").
     */
    public function run(): void
    {
        // Real CC-licensed demo photos (Wikimedia Commons). Falls back to generated images offline.
        if (count(glob(storage_path('app/demo-assets/photos/*.jpg')) ?: []) < 20) {
            rescue(fn () => $this->command->call('portal:fetch-demo-photos'), report: false);
        }

        $this->call([
            RolesAndUsersSeeder::class,
            CategorySeeder::class,
            PostSeeder::class,
            SiteSeeder::class,
        ]);

        ContentCache::bump();
    }
}
