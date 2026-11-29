<?php

namespace Database\Seeders;

use App\Models\TuitionJob;
use Illuminate\Database\Seeder;

class TuitionJobSeeder extends Seeder
{
    public function run(): void
    {
        $jobs = [
            [
                'title' => 'ক্লাস ১০ - পদার্থবিজ্ঞান ও রসায়ন শিক্ষক চাই',
                'student_class' => 'ক্লাস ৯-১০ (SSC Candidate)',
                'medium' => 'Bangla Medium',
                'subjects' => 'পদার্থবিজ্ঞান, রসায়ন, সাধারণ গণিত',
                'days' => '৪ দিন / সপ্তাহ',
                'city' => 'ঢাকা',
                'thana' => 'মিরপুর',
                'specific_location' => 'মিরপুর-১০, ঢাকা (মেট্রোরেল সংলগ্ন)',
                'salary' => '৳ ৫,৫০০ - ৬,৫০০ /মাস',
                'preferred_gender' => 'পুরুষ টিউটর অগ্রাধিকার',
                'preferred_uni' => 'BUET / DU টিউটর আবশ্যক',
                'parent_name' => 'জাকির হোসেন',
                'parent_phone' => '01711-234567',
            ],
            [
                'title' => 'HSC 2026 - উচ্চতর গণিত ও আইসিটি স্পেশাল',
                'student_class' => 'একাদশ-দ্বাদশ (HSC/College)',
                'medium' => 'English Version',
                'subjects' => 'Higher Math, ICT',
                'days' => '৩ দিন / সপ্তাহ',
                'city' => 'ঢাকা',
                'thana' => 'ধানমন্ডি',
                'specific_location' => 'ধানমন্ডি ২৭, ঢাকা',
                'salary' => '৳ ৭,০০০ - ৮,৫০০ /মাস',
                'preferred_gender' => 'যেকোনো শিক্ষক',
                'preferred_uni' => 'বুয়েট/আইবিএ অগ্রাধিকার',
                'parent_name' => 'ফারহানা করিম',
                'parent_phone' => '01819-876543',
            ],
            [
                'title' => 'ক্লাস ৭ - সব বিষয় (মহিলা টিউটর অগ্রাধিকার)',
                'student_class' => 'ক্লাস ৮ (Class 7-8)',
                'medium' => 'Bangla Medium',
                'subjects' => 'ইংরেজি, গণিত, বিজ্ঞান',
                'days' => '৫ দিন / সপ্তাহ',
                'city' => 'ঢাকা',
                'thana' => 'উত্তরা',
                'specific_location' => 'উত্তরা সেক্টর ৭, ঢাকা',
                'salary' => '৳ ৬,০০০ /মাস',
                'preferred_gender' => 'মহিলা টিউটর অগ্রাধিকার',
                'preferred_uni' => 'ঢাকা বিশ্ববিদ্যালয়/মেডিকেল',
                'parent_name' => 'নাজমা বেগম',
                'parent_phone' => '01912-349812',
            ],
            [
                'title' => 'চট্টগ্রাম: ক্লাস ৯ - গণিত ও পদার্থবিজ্ঞান',
                'student_class' => 'ক্লাস ৯-১০',
                'medium' => 'Bangla Medium',
                'subjects' => 'সাধারণ গণিত, পদার্থ',
                'days' => '৩ দিন / সপ্তাহ',
                'city' => 'চট্টগ্রাম',
                'thana' => 'জিইসি মোড়',
                'specific_location' => 'জিইসি মোড়, চট্টগ্রাম',
                'salary' => '৳ ৫,০০০ /মাস',
                'preferred_gender' => 'পুরুষ টিউটর অগ্রাধিকার',
                'preferred_uni' => 'CUET / Chittagong University',
                'parent_name' => 'আহমেদ উল্লাহ',
                'parent_phone' => '01611-998877',
            ],
            [
                'title' => 'রাজশাহী: HSC উচ্চতর গণিত টিউটর আবশ্যক',
                'student_class' => 'একাদশ-দ্বাদশ (HSC)',
                'medium' => 'Bangla Medium',
                'subjects' => 'উচ্চতর গণিত ১ম ও ২য় পত্র',
                'days' => '৩ দিন / সপ্তাহ',
                'city' => 'রাজশাহী',
                'thana' => 'বোয়ালিয়া',
                'specific_location' => 'বোয়ালিয়া, রাজশাহী',
                'salary' => '৳ ৪,৫০০ /মাস',
                'preferred_gender' => 'যেকোনো শিক্ষক',
                'preferred_uni' => 'RUET / রাজশাহী বিশ্ববিদ্যালয়',
                'parent_name' => 'মাহমুদুর রহমান',
                'parent_phone' => '01722-445566',
            ],
        ];

        foreach ($jobs as $job) {
            TuitionJob::query()->updateOrCreate(['title' => $job['title']], $job);
        }
    }
}
