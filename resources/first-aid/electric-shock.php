<?php

return [
    'icon' => 'zap',
    'group' => 'now',
    'call' => true,
    'timer' => 20,                  // minutes of tap water on a burn
    'bn' => [
        'title' => 'কারেন্টের শক',
        'line' => 'আগে মেইন সুইচ বন্ধ করুন, তার আগে মানুষটিকে ছোঁবেন না।',
        'words' => 'কারেন্ট শক কারেন্টে ধরা কারেন্ট লাগা বিদ্যুৎস্পৃষ্ট বিদ্যুতের শক ইলেকট্রিক শক তারে জড়ানো মেইন সুইচ current shock karent shok current e dhorse current lagse bidyut electric shok',
        'signs' => [
            'তার বা যন্ত্র ধরে আটকে আছে',
            'তার বা যন্ত্র ছোঁয়ার পর হঠাৎ পড়ে গেছে',
            'হাতে বা পায়ে পোড়া দাগ',
            'জ্ঞান নেই বা শ্বাস ঠিক নেই',
        ],
        'do' => [
            'সবার আগে মেইন সুইচ বন্ধ করুন।',
            'না পারলে শুকনো কাঠ বা প্লাস্টিকের ওপর দাঁড়িয়ে শুকনো লাঠি দিয়ে ঘরের তার সরান।',
            'কাউকে ৯৯৯ এ কল করতে বলুন।',
            'কারেন্ট বন্ধ হলে শ্বাস দেখুন। শ্বাস না থাকলে সিপিআর শুরু করুন।',
            'শ্বাস আছে কিন্তু জ্ঞান নেই, তাহলে কাত করে শোয়ান।',
            'কারেন্ট বন্ধ হওয়ার পর পোড়া জায়গায় ২০ মিনিট কলের পানি ঢালুন।',
        ],
        'dont' => [
            'কারেন্ট বন্ধ হওয়ার আগে মানুষটিকে হাত দিয়ে ধরবেন না।',
            'পানিতে দাঁড়িয়ে সুইচ বা তার ধরবেন না।',
            'রাস্তার বড় তার ছিঁড়ে পড়লে ৪০ হাতের (১৮ মিটার) মধ্যে যাবেন না।',
            'রাস্তার তার লাঠি দিয়েও সরাবেন না। ৯৯৯ এ জানিয়ে লাইন বন্ধের অপেক্ষা করুন।',
        ],
        'hospital' => 'শক অল্প মনে হলেও হাসপাতালে দেখান। ভেতরের ক্ষতি বাইরে থেকে বোঝা নাও যেতে পারে।',
    ],
    'en' => [
        'title' => 'Electric shock',
        'line' => 'Turn off the main switch first and do not touch the person before that.',
        'words' => 'electrocution electrocuted current wire mains power line electric burn',
        'signs' => [
            'Stuck to a wire or machine',
            'Fell suddenly after touching a wire or machine',
            'Burn marks on hands or feet',
            'Not awake or not breathing well',
        ],
        'do' => [
            'Before anything else, turn off the main switch.',
            'If not possible, stand on dry wood or plastic and move the house wire with a dry stick.',
            'Ask someone to call 999.',
            'Once the power is off, check breathing. If there is none, start CPR.',
            'If breathing but not awake, lay the person on the side.',
            'After the power is off, pour tap water on burns for 20 minutes.',
        ],
        'dont' => [
            'Do not touch the person before the power is off.',
            'Do not touch a switch or wire while standing in water.',
            'Fallen street power line: do not go within 18 metres (60 feet).',
            'Do not move a street line, even with a stick. Tell 999 and wait until it is off.',
        ],
        'hospital' => 'Get checked in hospital even after a small shock. Harm inside may not show outside.',
    ],
    'sources' => [
        'DGHS Bangladesh: Basic Life Support manual 2023' => 'https://dghs.portal.gov.bd/sites/default/files/files/dghs.portal.gov.bd/page/cf082bc6_0e14_49df_b72d_906254a8d21d/2023-10-09-04-33-38ee8ed1e31b98eb4e9fe148b1ac9200.pdf',
        'St John Ambulance Australia' => 'https://stjohn.org.au/assets/uploads/fact%20sheets/english/Fact%20sheets_electric%20shock.pdf',
        'Indian Red Cross: first aid manual' => 'https://www.indianredcross.org/wp-content/uploads/sites/37/2025/11/FA-manual-3.pdf',
    ],
];
