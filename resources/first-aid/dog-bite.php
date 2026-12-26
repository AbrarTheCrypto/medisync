<?php

return [
    'icon' => 'dog',
    'group' => 'now',
    'call' => false,
    'timer' => 15,                  // minutes of washing with soap and water
    'bn' => [
        'title' => 'কুকুর বা বিড়ালের কামড়',
        'line' => 'সাবান আর কলের পানি দিয়ে ১৫ মিনিট ধুয়ে আজই জলাতঙ্কের টিকা নিতে যান।',
        'words' => 'কুকুর কামড়ালে কুকুরে কামড় কুকুরে কামড়েছে বিড়াল কামড়ালে বিড়ালের আঁচড় বিড়ালের কামড় বানর শিয়াল বেজি বাদুড় জলাতঙ্ক র‍্যাবিস টিকা kukur kamrale kukur kamor kukure kamor kukure kamrano biral achor birale kamor banor shiyal beji badur jolatonko tika rabies dog bite',
        'signs' => [
            'কুকুর, বিড়াল, বানর, শিয়াল, বেজি বা বাদুড় কামড় বা আঁচড় দিয়েছে',
            'চামড়া ছিলে বা কেটে গেছে, রক্ত বের হোক বা না হোক',
            'কাটা জায়গায়, চোখে বা মুখে পশুর লালা লেগেছে',
            'বাদুড় গায়ে লেগেছে, দাগ না থাকলেও',
        ],
        'do' => [
            'পশুর কাছ থেকে সরুন। রক্ত খুব বেশি পড়লে আগে কাপড় দিয়ে চেপে ধরুন।',
            'সঙ্গে সঙ্গে সাবান আর কলের পানি দিয়ে টানা ১৫ মিনিট ধুয়ে নিন।',
            'কল না থাকলে মগে করে বারবার পরিষ্কার পানি ঢালুন।',
            'ধোয়ার পর ঘরে আয়োডিন থাকলে লাগিয়ে দিন।',
            'আজই উপজেলা স্বাস্থ্য কমপ্লেক্স বা জেলা সদর হাসপাতালে যান। টিকা সেখানে বিনা পয়সায়।',
            'রক্ত বের হয়ে থাকলে ডাক্তারকে বলুন। আরেকটা ইনজেকশন আর টিটেনাস টিকাও লাগতে পারে।',
            'ডাক্তারের দেওয়া তারিখ মেনে টিকার সব ডোজ শেষ করুন।',
        ],
        'dont' => [
            'মরিচ, লবণ, চুন, হলুদ, কলা, তেল বা ছাই লাগাবেন না।',
            'কামড়ের জায়গা ব্যান্ডেজ দিয়ে ঢাকবেন না। সেলাই লাগবে কি না, ডাক্তার ঠিক করবেন।',
            'কলা পড়া, থালা পড়া বা ঝাড়ফুঁকের ভরসায় টিকা বাদ দেবেন না।',
            'পশুটা পোষা হলেও বা সুস্থ দেখালেও টিকা নিতে দেরি করবেন না।',
        ],
        'hospital' => 'শুধু আঁচড় হলে, রক্ত না বের হলে বা কামড় কয়েক দিন আগের হলেও টিকা নিতে যান। কোথায় টিকা আছে, ১৬২৬৩ এ কল করে জেনে নিন।',
    ],
    'en' => [
        'title' => 'Dog or cat bite',
        'line' => 'Wash with soap and tap water for 15 minutes, then go for the rabies vaccine today.',
        'words' => 'rabies animal bite cat scratch monkey fox bat mongoose vaccine injection',
        'signs' => [
            'A dog, cat, monkey, fox, mongoose or bat has bitten or scratched',
            'The skin is scraped or cut, with or without blood',
            'Animal spit got on a cut, in the eyes or in the mouth',
            'A bat touched the skin, even without a mark',
        ],
        'do' => [
            'Get away from the animal. If the bite bleeds heavily, first press on it with a cloth.',
            'Wash at once with soap and tap water for 15 minutes without a break.',
            'No tap? Pour clean water again and again with a mug.',
            'After washing, put on iodine if you have it at home.',
            'Go to the upazila health complex or district hospital today. The vaccine is free there.',
            'If it bled, tell the doctor. A second injection and a tetanus injection may be needed too.',
            'Keep to the dates the doctor gives and finish every dose of the vaccine.',
        ],
        'dont' => [
            'Do not put on chilli, salt, lime paste, turmeric, banana, oil or ash.',
            'Do not cover the bite with a bandage. The doctor decides about stitches.',
            'Do not skip the vaccine and rely on charms or a healer.',
            'Do not delay the vaccine, even if the animal is a pet or looks healthy.',
        ],
        'hospital' => 'Go for the vaccine even if it is only a scratch, did not bleed or happened days ago. Call 16263 to ask where the vaccine is.',
    ],
    'sources' => [
        'DGHS Bangladesh: animal bite guideline 2021' => 'https://tac-cpa-antcpa-app-liv.azurewebsites.net/media/1740/national-guideline-for-animal-bite-management.pdf',
        'WHO: rabies' => 'https://www.who.int/news-room/fact-sheets/detail/rabies',
        'WHO Western Pacific: rabies wound care' => 'https://www.who.int/westernpacific/health-topics/rabies',
    ],
];
