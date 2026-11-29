<?php

namespace Database\Seeders;

use App\Models\Tutor;
use Illuminate\Database\Seeder;

class TutorSeeder extends Seeder
{
    public function run(): void
    {
        $tutors = [
            [
                'name' => 'তানজিলা সুলতানা',
                'gender' => 'female',
                'university' => 'ঢাকা বিশ্ববিদ্যালয় (DU)',
                'department' => 'Department of English',
                'city' => 'ঢাকা',
                'thana' => 'ধানমন্ডি',
                'area_details' => 'ধানমন্ডি, লালমাটিয়া, ফার্মগেট',
                'medium_experience' => 'Bangla & English Version',
                'subjects' => 'English, Bangla, Social Science',
                'classes' => 'Class 6 - HSC',
                'expected_salary' => '৳ ৬,০০০ - ৮,০০০',
                'rating' => 4.9,
                'verified' => true,
                'voice_intro_text' => 'আসসালামু আলাইকুম, আমি তানজিলা সুলতানা। ঢাকা বিশ্ববিদ্যালয় থেকে ইংরেজিতে পড়ছি। শিক্ষার্থীদের বেসিক গ্রামার ও রিডিং স্কিল স্ট্রং করায় আমার বিশেষ নজর থাকে।',
                'video_intro_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4',
                'photo' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'name' => 'সাকিব আল মাহমুদ',
                'gender' => 'male',
                'university' => 'BUET (বুয়েট)',
                'department' => 'Mechanical Engineering (ME)',
                'city' => 'ঢাকা',
                'thana' => 'মিরপুর',
                'area_details' => 'মিরপুর, কল্যাণপুর, শ্যামলী',
                'medium_experience' => 'English Version & Medium',
                'subjects' => 'Higher Math, Physics, Chemistry',
                'classes' => 'SSC & HSC, Admission',
                'expected_salary' => '৳ ৮,০০০ - ১০,০০০',
                'rating' => 5.0,
                'verified' => true,
                'voice_intro_text' => 'হ্যালো, আমি সাকিব। বুয়েটে পড়ছি। ফিজিক্স ও হায়ার ম্যাথের জটিল ক্যালকুলেশনগুলো প্র্যাক্টিক্যালি ভিজ্যুয়ালাইজ করে শেখানোই আমার মূল টেকনিক।',
                'video_intro_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4',
                'photo' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&q=80',
            ],
            [
                'name' => 'তাহসিন বিনতে কবির',
                'gender' => 'female',
                'university' => 'চট্টগ্রাম বিশ্ববিদ্যালয় (CU)',
                'department' => 'Physics 3rd Year',
                'city' => 'চট্টগ্রাম',
                'thana' => 'জিইসি মোড়',
                'area_details' => 'জিইসি, চকবাজার, খুলশী',
                'medium_experience' => 'Bangla Medium',
                'subjects' => 'Physics, Math',
                'classes' => 'Class 8 - SSC',
                'expected_salary' => '৳ ৫,০০০ - ৬,৫০০',
                'rating' => 4.8,
                'verified' => true,
                'voice_intro_text' => 'নমস্কার/সালাম। আমি তাহসিন। বিজ্ঞান বিভাগের কঠিন কনসেপ্টগুলো সহজ উদাহরণ দিয়ে স্টুডেন্টদের বুঝিয়ে থাকি।',
                'video_intro_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerJoyrides.mp4',
                'photo' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=150&q=80',
            ],
        ];

        foreach ($tutors as $tutor) {
            Tutor::query()->updateOrCreate(['name' => $tutor['name']], $tutor);
        }
    }
}
