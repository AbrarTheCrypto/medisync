<?php

return [
    'icon' => 'waves',
    'group' => 'now',
    'call' => true,
    'beat' => 110,                  // step 4 needs the same beat as CPR
    'bn' => [
        'title' => 'পানিতে ডোবা',
        'line' => 'শ্বাস না থাকলে পানি বের করতে যাবেন না, আগে ৫ বার মুখে শ্বাস দিন।',
        'words' => 'পানিতে পড়া পানিতে পড়লে পানিতে ডুবে গেছে পুকুরে পড়া বালতিতে পড়া নদীতে ডোবা শিশু ডুবে যাওয়া panite pora panite porle panite duba pani te dube gese pukure pora baltite pora drowning',
        'signs' => [
            'তোলার পর ডাকলে সাড়া দেয় না',
            'শ্বাস নেই বা শুধু খাবি খায়',
            'কাশে, বমি করে বা শ্বাস নিতে কষ্ট হয়',
            'ডোবার সময় অনেকে চুপ থাকে, ডাকতে পারে না',
        ],
        'do' => [
            'গভীর পানিতে না নেমে বাঁশ, দড়ি বা ভাসে এমন কিছু এগিয়ে দিন।',
            'তুলে শক্ত জায়গায় চিত করে শোয়ান। কাউকে ৯৯৯ এ কল করতে বলুন।',
            'শ্বাস না থাকলে মাথা পেছনে হেলিয়ে, নাক চেপে, আগে ৫ বার মুখে শ্বাস দিন।',
            'তারপর বুকের মাঝখানে ৩০ চাপ আর ২ শ্বাস, এভাবে চালিয়ে যান।',
            'একা থাকলে আর ফোন না থাকলে, ১ মিনিট এভাবে করে সাহায্য আনতে যান।',
            'বমি হলে এক পাশে কাত করে মুখ পরিষ্কার করুন, তারপর আবার শুরু করুন।',
            'শ্বাস ফিরলে কাত করে শোয়ান, ভেজা কাপড় বদলে শুকনো কাপড়ে ঢাকুন।',
        ],
        'dont' => [
            'শিশুকে মাথার ওপর তুলে বা পা ধরে ঘোরাবেন না।',
            'পেটে চাপ দিয়ে পানি বের করবেন না। বমি এসে গলায় আটকাতে পারে।',
            'গায়ে লবণ বা ছাই মাখাবেন না। এতে শ্বাস দিতে দেরি হয়।',
            'শ্বাস দিতে না পারলে বসে থাকবেন না, শুধু বুকে চাপ দিন।',
        ],
        'hospital' => 'ভালো লাগলেও সেদিনই হাসপাতালে নিন। শ্বাসকষ্ট পরে শুরু হতে পারে।',
    ],
    'en' => [
        'title' => 'Drowning',
        'line' => 'If not breathing, do not try to get the water out, first give 5 breaths.',
        'words' => 'drowned fell in water pond river bucket child under water near drowning',
        'signs' => [
            'No answer when you call after the rescue',
            'No breathing, or only gasps',
            'Coughs, vomits or struggles to breathe',
            'Many people drown quietly and cannot call out',
        ],
        'do' => [
            'Stay out of deep water. Reach out a pole, a rope or something that floats.',
            'Lay the person flat on hard ground. Ask someone to call 999.',
            'If not breathing, tilt the head back, pinch the nose and first give 5 breaths.',
            'Then 30 pushes on the middle of the chest and 2 breaths, again and again.',
            'If alone without a phone, do this for 1 minute, then go for help.',
            'If vomit comes, turn to the side, clear the mouth and start again.',
            'If breathing returns, lay on the side and change wet clothes for dry ones.',
        ],
        'dont' => [
            'Do not spin a child over your head or by the feet.',
            'Do not press the belly to get water out. Vomit can block the throat.',
            'Do not rub salt or ash on the body. It delays the breaths.',
            'If you cannot give breaths, do not hold back. Push on the chest only.',
        ],
        'hospital' => 'Go to hospital the same day even if the person feels well. Breathing trouble can start later.',
    ],
    'sources' => [
        'DGHS Bangladesh: Basic Life Support manual 2023' => 'https://dghs.portal.gov.bd/sites/default/files/files/dghs.portal.gov.bd/page/cf082bc6_0e14_49df_b72d_906254a8d21d/2023-10-09-04-33-38ee8ed1e31b98eb4e9fe148b1ac9200.pdf',
        'International Red Cross and Red Crescent 2025' => 'https://www.ifrc.org/sites/default/files/2026-03/IFRC%20International%20First%20Aid,%20Resuscitation%20and%20Education%20Guidelines%202025.pdf',
        'St John Ambulance' => 'https://www.sja.org.uk/first-aid-advice/drowning/',
    ],
];
