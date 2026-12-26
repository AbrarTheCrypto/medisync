<?php

return [
    'icon' => 'bandage',
    'group' => 'home',
    'call' => false,
    'timer' => 10,                  // minutes of pressing on a small cut
    'bn' => [
        'title' => 'ছোট কাটাছেঁড়া',
        'line' => 'চেপে ধরে রক্ত থামান, পরিষ্কার পানিতে ধুয়ে ঢেকে রাখুন, টিটেনাস টিকার সময় দেখে নিন।',
        'words' => 'কেটে গেলে কেটে গেছে হাত কাটা পা কাটা ছিলে গেছে চামড়া ছেঁড়া ঘা ক্ষত পেরেক ফোটা জং টিটেনাস ধনুষ্টংকার kete gele kete gese hat kata chile gese gha perek fota jong titenas tetanus cut',
        'signs' => [
            'কাটা ছোট, রক্ত অল্প, চেপে ধরলে থেমে যায়',
            'চামড়া ছিলে গেছে, জ্বালা করে',
            'পরে ঘা হলে জায়গাটা লাল আর গরম হয়, ফোলে বা পুঁজ হয়',
        ],
        'do' => [
            'আগে নিজের হাত সাবান দিয়ে ধুয়ে নিন।',
            'পরিষ্কার কাপড় দিয়ে টানা ১০ মিনিট চেপে ধরুন।',
            'রক্ত থামলে কলের পরিষ্কার পানিতে ধুয়ে ময়লা বের করে দিন।',
            'আলতো চেপে শুকিয়ে পরিষ্কার ব্যান্ডেজ বা কাপড় দিয়ে ঢেকে দিন।',
            'রোজ দেখুন। ব্যান্ডেজ ভিজে বা ময়লা হলে বদলে দিন।',
            'গভীর, নোংরা বা পেরেকের কাটায় শেষ টিটেনাস টিকার ৫ বছর পার হলে আবার নিন।',
            'ছোট পরিষ্কার কাটায় সময়টা ১০ বছর। কখনো না নিলে বা মনে না থাকলে এখনই নিন।',
        ],
        'dont' => [
            'ছাই, মাটি, গোবর, চুন বা তেল লাগাবেন না।',
            'ভেতরে কিছু গেঁথে থাকলে টেনে বের করবেন না, হাসপাতালে যান।',
            'কাটা জায়গা ঘষবেন না, খুঁটবেন না।',
        ],
        'hospital' => 'কাটা গভীর, ২ ইঞ্চির বেশি, মুখে বা হাতের তালুতে হলে, ১০ মিনিটেও রক্ত না থামলে, কিংবা পরে লাল, গরম, পুঁজ বা জ্বর হলে ডাক্তার দেখান।',
    ],
    'en' => [
        'title' => 'Small cut or scrape',
        'line' => 'Press to stop the blood, wash with clean water, cover it and check when the tetanus injection is due.',
        'words' => 'graze scratch wound finger knife nail rust tetanus infected wound pus',
        'signs' => [
            'A small cut with little blood that stops when you press',
            'The skin is scraped and stings',
            'If it gets infected later, it turns red and hot, swells or has pus',
        ],
        'do' => [
            'First wash your own hands with soap.',
            'Press with a clean cloth for 10 minutes without a break.',
            'When the blood stops, rinse out the dirt with clean tap water.',
            'Pat it dry and cover it with a clean dressing or cloth.',
            'Look at it every day. Change the dressing when it is wet or dirty.',
            'Deep, dirty or nail cut: get a new tetanus injection if the last is 5 years old.',
            'For a small clean cut it is 10 years. Never had one or not sure: get it now.',
        ],
        'dont' => [
            'Do not put on ash, soil, cow dung, lime paste or oil.',
            'Do not pull out anything stuck deep inside, go to hospital.',
            'Do not rub or pick at the cut.',
        ],
        'hospital' => 'See a doctor if the cut is deep, longer than 2 inches, on the face or palm, still bleeds after 10 minutes, or later brings redness, heat, pus or fever.',
    ],
    'sources' => [
        'NHS 111 Wales' => 'https://111.wales.nhs.uk/encyclopaedia/c/article/cutsandgrazes?locale=en',
        'CDC: tetanus' => 'https://www.cdc.gov/tetanus/hcp/clinical-guidance/',
        'DGHS Bangladesh: Basic Life Support manual 2023' => 'https://dghs.portal.gov.bd/sites/default/files/files/dghs.portal.gov.bd/page/cf082bc6_0e14_49df_b72d_906254a8d21d/2023-10-09-04-33-38ee8ed1e31b98eb4e9fe148b1ac9200.pdf',
    ],
];
