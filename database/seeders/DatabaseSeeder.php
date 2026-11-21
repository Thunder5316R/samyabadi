<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            ['national', 'জাতীয়', ['সরকার', 'সংসদ', 'আইন-আদালত', 'দুর্ঘটনা']],
            ['politics', 'রাজনীতি', ['দল', 'নির্বাচন', 'সংসদ']],
            ['countrywide', 'সারাদেশ', ['ঢাকা', 'চট্টগ্রাম', 'রাজশাহী', 'খুলনা', 'বরিশাল', 'সিলেট', 'রংপুর', 'ময়মনসিংহ']],
            ['international', 'আন্তর্জাতিক', ['এশিয়া', 'মধ্যপ্রাচ্য', 'ইউরোপ', 'আমেরিকা', 'আফ্রিকা']],
            ['economy', 'অর্থনীতি', ['বাজার', 'ব্যাংক', 'শিল্প', 'বাজেট']],
            ['sports', 'খেলা', ['ক্রিকেট', 'ফুটবল', 'অন্যান্য']],
            ['entertainment', 'বিনোদন', ['সিনেমা', 'নাটক', 'সংগীত', 'ওটিটি']],
            ['technology', 'প্রযুক্তি', ['মোবাইল', 'ইন্টারনেট', 'স্টার্টআপ']],
            ['lifestyle', 'জীবনযাপন', ['খাবার', 'ভ্রমণ', 'ফ্যাশন']],
            ['education', 'শিক্ষা', ['পরীক্ষা', 'ক্যাম্পাস', 'ভর্তি']],
            ['health', 'স্বাস্থ্য', ['চিকিৎসা', 'পুষ্টি']],
            ['opinion', 'মতামত', ['সম্পাদকীয়', 'কলাম', 'সাক্ষাৎকার']],
            ['video', 'ভিডিও', []],
        ];
        foreach ($sections as $i => [$slug, $name, $subs]) {
            $c = Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'position' => $i + 1, 'show_on_home' => $slug !== 'video']);
            foreach ($subs as $j => $sub) {
                Category::firstOrCreate(['slug' => $slug.'-'.($j + 1)], ['name' => $sub, 'parent_id' => $c->id, 'position' => $j + 1]);
            }
        }

        // 8 divisions and 64 districts. Upazilas: Noakhali now; load the full list with PlacesSeeder from an open dataset.
        $divisions = [
            'ঢাকা' => ['ঢাকা', 'গাজীপুর', 'নারায়ণগঞ্জ', 'নরসিংদী', 'মানিকগঞ্জ', 'মুন্সীগঞ্জ', 'টাঙ্গাইল', 'কিশোরগঞ্জ', 'ফরিদপুর', 'গোপালগঞ্জ', 'মাদারীপুর', 'রাজবাড়ী', 'শরীয়তপুর'],
            'চট্টগ্রাম' => ['চট্টগ্রাম', 'কক্সবাজার', 'কুমিল্লা', 'ফেনী', 'নোয়াখালী', 'লক্ষ্মীপুর', 'চাঁদপুর', 'ব্রাহ্মণবাড়িয়া', 'রাঙামাটি', 'খাগড়াছড়ি', 'বান্দরবান'],
            'রাজশাহী' => ['রাজশাহী', 'নাটোর', 'নওগাঁ', 'চাঁপাইনবাবগঞ্জ', 'পাবনা', 'সিরাজগঞ্জ', 'বগুড়া', 'জয়পুরহাট'],
            'খুলনা' => ['খুলনা', 'বাগেরহাট', 'সাতক্ষীরা', 'যশোর', 'নড়াইল', 'মাগুরা', 'ঝিনাইদহ', 'কুষ্টিয়া', 'চুয়াডাঙ্গা', 'মেহেরপুর'],
            'বরিশাল' => ['বরিশাল', 'পটুয়াখালী', 'ভোলা', 'পিরোজপুর', 'ঝালকাঠি', 'বরগুনা'],
            'সিলেট' => ['সিলেট', 'সুনামগঞ্জ', 'হবিগঞ্জ', 'মৌলভীবাজার'],
            'রংপুর' => ['রংপুর', 'দিনাজপুর', 'কুড়িগ্রাম', 'গাইবান্ধা', 'লালমনিরহাট', 'নীলফামারী', 'পঞ্চগড়', 'ঠাকুরগাঁও'],
            'ময়মনসিংহ' => ['ময়মনসিংহ', 'জামালপুর', 'নেত্রকোনা', 'শেরপুর'],
        ];
        foreach ($divisions as $d => $districts) {
            $div = Place::firstOrCreate(['parent_id' => null, 'name' => $d], ['level' => 'division', 'slug' => Str::slug($d) ?: md5($d)]);
            foreach ($districts as $name) {
                Place::firstOrCreate(['parent_id' => $div->id, 'name' => $name], ['level' => 'district', 'slug' => md5($name)]);
            }
        }
        $noakhali = Place::where('level', 'district')->where('name', 'নোয়াখালী')->first();
        foreach (['নোয়াখালী সদর', 'বেগমগঞ্জ', 'চাটখিল', 'কোম্পানীগঞ্জ', 'হাতিয়া', 'সেনবাগ', 'সোনাইমুড়ী', 'সুবর্ণচর', 'কবিরহাট'] as $u) {
            Place::firstOrCreate(['parent_id' => $noakhali->id, 'name' => $u], ['level' => 'upazila', 'slug' => md5($u)]);
        }

        // First admin comes from environment variables; there is no default password.
        if (($email = env('ADMIN_EMAIL')) && ($pw = env('ADMIN_PASSWORD')) && strlen($pw) >= 12) {
            User::firstOrCreate(['email' => $email], ['name' => 'প্রধান অ্যাডমিন', 'password' => $pw, 'role' => 'admin']);
        }
    }
}
