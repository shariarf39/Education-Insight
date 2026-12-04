<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndUsersSeeder extends Seeder
{
    /** Demo accounts — every password is "password". Change them before going live! */
    public const ACCOUNTS = [
        ['Super Admin', 'সুপার অ্যাডমিন', 'Super Admin', 'superadmin@educationinsight.test', null],
        ['Admin', 'মো. আরিফুল হক', 'Ariful Haque', 'admin@educationinsight.test', 'প্রশাসক'],
        ['Editor', 'মোহাম্মদ রফিকুল ইসলাম', 'Rafiqul Islam', 'editor@educationinsight.test', 'সম্পাদক'],
        ['Sub-editor', 'তাসলিমা আক্তার', 'Taslima Akter', 'subeditor@educationinsight.test', 'সহ-সম্পাদক'],
        ['Reporter', 'নাজমুল হাসান', 'Nazmul Hasan', 'reporter@educationinsight.test', 'নিজস্ব প্রতিবেদক'],
        ['Contributor', 'ফারহানা ইয়াসমিন', 'Farhana Yasmin', 'contributor@educationinsight.test', 'অতিথি লেখক'],
        ['SEO Manager', 'সাকিব রহমান', 'Sakib Rahman', 'seo@educationinsight.test', 'এসইও ম্যানেজার'],
        ['Ad Manager', 'জান্নাতুল ফেরদৌস', 'Jannatul Ferdous', 'ads@educationinsight.test', 'বিজ্ঞাপন ব্যবস্থাপক'],
    ];

    public const REPORTERS = [
        ['মাহমুদুল হাসান', 'Mahmudul Hasan', 'বিশ্ববিদ্যালয় প্রতিবেদক'],
        ['শারমিন সুলতানা', 'Sharmin Sultana', 'শিক্ষা বিষয়ক প্রতিবেদক'],
        ['রাকিবুল ইসলাম', 'Rakibul Islam', 'স্টাফ রিপোর্টার, চট্টগ্রাম'],
        ['নুসরাত জাহান', 'Nusrat Jahan', 'ক্যাম্পাস প্রতিবেদক'],
        ['আব্দুল্লাহ আল মামুন', 'Abdullah Al Mamun', 'জেলা প্রতিনিধি, রাজশাহী'],
        ['ড. সেলিনা আক্তার', 'Dr. Selina Akter', 'শিক্ষাবিদ ও কলাম লেখক'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (Permissions::roleMatrix() as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        foreach (self::ACCOUNTS as [$role, $name, $nameEn, $email, $designation]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'name_en' => $nameEn, 'password' => 'password', 'type' => 'staff', 'is_active' => true,
                'is_reporter' => in_array($role, ['Editor', 'Reporter', 'Contributor'], true), 'designation' => $designation,
                'bio' => $designation ? "{$name} এডুকেশন ইনসাইট ২৪/৭-এর {$designation}।" : null,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$role]);
        }

        foreach (self::REPORTERS as $i => [$name, $nameEn, $designation]) {
            $user = User::updateOrCreate(['email' => 'reporter'.($i + 2).'@educationinsight.test'], [
                'name' => $name, 'name_en' => $nameEn, 'password' => 'password', 'type' => 'staff', 'is_reporter' => true,
                'designation' => $designation, 'is_active' => true,
                'bio' => "{$name} দীর্ঘদিন ধরে শিক্ষা বিষয়ক সাংবাদিকতা ও লেখালেখির সঙ্গে যুক্ত।",
                'social_links' => ['facebook' => 'https://facebook.com/', 'linkedin' => 'https://linkedin.com/'],
            ]);
            $user->syncRoles([str_contains($designation, 'কলাম') ? 'Contributor' : 'Reporter']);
        }

        User::updateOrCreate(['email' => 'reader@educationinsight.test'], ['name' => 'পাঠক', 'password' => 'password', 'type' => 'reader']);
    }
}
