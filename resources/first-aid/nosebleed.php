<?php

return [
    'icon' => 'droplet',
    'group' => 'home',
    'call' => false,
    'timer' => 15,                  // minutes of pinching without letting go
    'bn' => [
        'title' => 'নাক দিয়ে রক্ত পড়া',
        'line' => 'সামনে ঝুঁকে বসে নাকের নরম জায়গাটা টানা ১৫ মিনিট চেপে ধরুন।',
        'words' => 'নাকে রক্ত নাক ফাটা নাকসির নাকের রক্ত বন্ধ নাক দিয়ে রক্ত পড়লে nake rokto nak diye rokto nak diye rokto porle nak fata naker rokto nosebleed epistaxis',
        'signs' => [
            'নাকের এক বা দুই পাশ দিয়ে রক্ত পড়ে',
            'গলার ভেতর রক্ত নামে বা মুখে রক্ত আসে',
            'নাক খোঁটা, জোরে ঝাড়া বা শুকনো নাক থেকে শুরু হতে পারে',
        ],
        'do' => [
            'সোজা হয়ে বসে মাথা একটু সামনে ঝোঁকান।',
            'নাকের শক্ত হাড়ের ঠিক নিচে নরম জায়গাটা দুই আঙুলে চেপে ধরুন।',
            'টানা ১৫ মিনিট ধরে রাখুন। মাঝে ছেড়ে দেখবেন না।',
            'এ সময় মুখ দিয়ে শ্বাস নিন।',
            'মুখে রক্ত এলে গিলবেন না, থু করে ফেলুন।',
            'রক্ত থামলে মাথা উঁচু রেখে বিশ্রাম নিন।',
            'রক্ত পাতলা করার ওষুধ খেলে ডাক্তারকে জানান।',
        ],
        'dont' => [
            'মাথা পেছনে হেলাবেন না, চিত হয়ে শোবেন না। রক্ত গলায় চলে যায়।',
            '২৪ ঘণ্টা নাক ঝাড়বেন না, খুঁটবেন না।',
            '২৪ ঘণ্টা ভারী কাজ করবেন না, গরম চা খাবেন না।',
        ],
        'hospital' => '১৫ মিনিট চেপে ধরার পরও রক্ত না থামলে, মাথায় আঘাতের পর হলে বা মাথা ঘুরলে হাসপাতালে যান। ২ বছরের ছোট বাচ্চা হলে ডাক্তার দেখান।',
    ],
    'en' => [
        'title' => 'Nosebleed',
        'line' => 'Sit, lean forward and pinch the soft part of the nose for 15 minutes without a break.',
        'words' => 'bloody nose nose bleeding blood from nose epistaxis',
        'signs' => [
            'Blood comes from one or both sides of the nose',
            'Blood runs down the throat or into the mouth',
            'It can start from picking, hard blowing or a dry nose',
        ],
        'do' => [
            'Sit up and lean the head a little forward.',
            'Pinch the soft part, just below the hard bone, with two fingers.',
            'Hold for 15 minutes without a break. Do not let go to check.',
            'Breathe through the mouth during this time.',
            'If blood comes into the mouth, spit it out and do not swallow it.',
            'When it stops, rest with the head raised.',
            'Tell a doctor if you take blood thinners.',
        ],
        'dont' => [
            'Do not tip the head back or lie flat. The blood runs into the throat.',
            'For 24 hours do not blow or pick the nose.',
            'For 24 hours do no heavy work and drink no hot tea.',
        ],
        'hospital' => 'Go to hospital if it still bleeds after 15 minutes of pinching, came after a blow to the head or you feel dizzy. Take a child under 2 years to a doctor.',
    ],
    'sources' => [
        'NHS' => 'https://www.nhs.uk/conditions/nosebleed/',
        'International Red Cross and Red Crescent 2025' => 'https://www.ifrc.org/sites/default/files/2026-03/IFRC%20International%20First%20Aid,%20Resuscitation%20and%20Education%20Guidelines%202025.pdf',
        'DGHS Bangladesh: Basic Life Support manual 2023' => 'https://dghs.portal.gov.bd/sites/default/files/files/dghs.portal.gov.bd/page/cf082bc6_0e14_49df_b72d_906254a8d21d/2023-10-09-04-33-38ee8ed1e31b98eb4e9fe148b1ac9200.pdf',
    ],
];
