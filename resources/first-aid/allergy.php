<?php

return [
    'icon' => 'shield-alert',
    'group' => 'now',
    'call' => true,
    'timer' => 5,                   // minutes until a second injection
    'bn' => [
        'title' => 'মারাত্মক অ্যালার্জি',
        'line' => 'গলা ফুলে গেলে বা শ্বাসকষ্ট হলে অ্যালার্জির বড়ির ভরসায় থাকবেন না, হাসপাতালে যান।',
        'words' => 'এলার্জি অ্যানাফিল্যাক্সিস মুখ ফুলে গেছে মুখ ফোলা ঠোঁট ফোলা গলা ফোলা চাকা চাকা দাগ চুলকানি মৌমাছি বোলতা ভিমরুল হুল চিংড়ি ওষুধের রিঅ্যাকশন alargi elarji alergy mukh fula thot fula gola fula moumachi bolta vimrul hul chaka chaka chulkani',
        'signs' => [
            'ঠোঁট, জিহ্বা বা গলা ফুলে যায়',
            'শ্বাসকষ্ট, শোঁ শোঁ শব্দ বা গলা চেপে আসে',
            'গায়ে চাকা চাকা ফোলা দাগ ও চুলকানি',
            'পেটব্যথা, বমি বা পাতলা পায়খানা',
            'মাথা ঘোরে, ফ্যাকাশে হয়ে পড়ে যায়',
        ],
        'do' => [
            'ডাক্তারের দেওয়া অ্যাড্রেনালিন ইনজেকশন (অটো-ইনজেক্টর) থাকলে এখনই উরুর বাইরের পাশে দিন।',
            '৯৯৯ এ কল করে বলুন, মারাত্মক অ্যালার্জি হয়েছে।',
            'ইনজেকশন না থাকলে দেরি না করে সবচেয়ে কাছের হাসপাতালে নিন।',
            'চিত করে শুইয়ে পা উঁচু করুন। শ্বাসকষ্ট বেশি হলে হেলান দিয়ে বসান।',
            'হুল গায়ে বিঁধে থাকলে তুলে ফেলুন।',
            '৫ মিনিটেও না কমলে, আরেকটা ইনজেকশন থাকলে সেটাও দিন।',
            'শ্বাস বন্ধ হলে সিপিআর শুরু করুন।',
        ],
        'dont' => [
            'উঠে দাঁড়াতে বা হাঁটতে দেবেন না, ভালো লাগলেও নয়।',
            'শুধু অ্যালার্জির বড়ি খাইয়ে অপেক্ষা করবেন না। বড়ি দেরিতে কাজ করে।',
            'যে খাবার বা ওষুধে হয়েছে, সেটা আর দেবেন না।',
            'গর্ভবতী হলে চিত করে শোয়াবেন না, বাঁ কাতে শোয়ান।',
        ],
        'hospital' => 'ভালো লাগলেও হাসপাতালে যান। কয়েক ঘণ্টা পর আবার শুরু হতে পারে।',
    ],
    'en' => [
        'title' => 'Severe allergy',
        'line' => 'Swollen throat or hard breathing: do not rely on allergy tablets, go to hospital.',
        'words' => 'anaphylaxis allergic reaction swollen lips face hives rash bee wasp sting shrimp peanut medicine reaction epipen',
        'signs' => [
            'Lips, tongue or throat swell',
            'Hard to breathe, wheezing or a tight throat',
            'Itchy raised patches on the skin',
            'Belly pain, vomiting or diarrhoea',
            'Dizzy, turns pale and collapses',
        ],
        'do' => [
            'If a doctor gave an adrenaline injection (auto-injector), use it now on the outer thigh.',
            'Call 999 and say it is a severe allergy.',
            'Without an injection, go to the nearest hospital without delay.',
            'Lay flat and raise the legs. If breathing is hard, sit up leaning back.',
            'If a sting is still in the skin, take it out.',
            'If no better after 5 minutes, give another injection if there is one.',
            'If breathing stops, start CPR.',
        ],
        'dont' => [
            'Do not let the person stand or walk, even when they feel better.',
            'Do not just give allergy tablets and wait. Tablets work slowly.',
            'Do not give that food or medicine again.',
            'If pregnant, do not lay flat on the back, lay on the left side.',
        ],
        'hospital' => 'Go to hospital even when it gets better. It can start again hours later.',
    ],
    'sources' => [
        'NHS' => 'https://www.nhs.uk/conditions/anaphylaxis/',
        'American Red Cross' => 'https://www.redcross.org/take-a-class/resources/articles/anaphylaxis-awareness-and-response',
        'International Red Cross and Red Crescent 2025' => 'https://www.ifrc.org/sites/default/files/2026-03/IFRC%20International%20First%20Aid,%20Resuscitation%20and%20Education%20Guidelines%202025.pdf',
    ],
];
