<?php

return [
    'icon' => 'eye',
    'group' => 'now',
    'call' => false,
    'timer' => 20,                  // minutes of rinsing after a chemical
    'bn' => [
        'title' => 'চোখে কিছু পড়লে',
        'line' => 'চুন, গুঁড়া সাবান বা অ্যাসিড চোখে গেলে এখনই ২০ মিনিট পানি ঢালুন, তারপর হাসপাতালে যান।',
        'words' => 'চোখে ময়লা চোখে ধুলা চোখে পোকা চোখে চুন চোখে সাবান ডিটারজেন্ট ব্যাটারির পানি চোখ জ্বালা চোখ লাল চোখে কিছু গেছে chokhe kichu porle chokhe moyla chokhe dhula chokhe poka chokhe chun chokhe saban chokh jala chokh lal eye injury',
        'signs' => [
            'চোখ জ্বলে, খচখচ করে, পানি পড়ে',
            'চোখ লাল হয় বা ফুলে যায়',
            'চোখ খুলতে বা আলোর দিকে তাকাতে কষ্ট হয়',
            'ঝাপসা বা কম দেখে',
        ],
        'do' => [
            'কেমিক্যাল গেলে সঙ্গে সঙ্গে পরিষ্কার পানি ঢালা শুরু করুন।',
            'মাথা কাত করুন, যে চোখে গেছে সেটা নিচের দিকে রাখুন।',
            'আঙুল দিয়ে চোখের দুই পাতা খুলে ধরুন।',
            'নাকের পাশ থেকে বাইরের দিকে হালকা ধারায় পানি ঢালুন।',
            'ঘড়ি ধরে অন্তত ২০ মিনিট ধুতে থাকুন।',
            'তারপর চোখের ডাক্তার আছে এমন হাসপাতালে যান। পথেও পানি দিন।',
            'শুধু ধুলা বা পোকা পড়লে পানি দিয়ে ধুয়ে বের করে দিন।',
        ],
        'dont' => [
            'চোখ ডলবেন না। তাতে আরও ক্ষতি হয়।',
            'চোখে কিছু বিঁধে থাকলে বের করবেন না। আলতো করে ঢেকে হাসপাতালে নিন।',
            'পানি ছাড়া আর কিছু দেবেন না, লেবু, দুধ বা মধুও না।',
            'ডাক্তার না বললে কোনো ড্রপ বা মলম দেবেন না।',
        ],
        'hospital' => 'কেমিক্যাল গেলে, ধোয়ার পর ভালো লাগলেও হাসপাতালে যান। অন্য কিছু হলে ব্যথা, লাল ভাব বা ঝাপসা না কমলে যান।',
    ],
    'en' => [
        'title' => 'Something in the eye',
        'line' => 'If lime, washing powder or acid gets in the eye, pour water for 20 minutes now, then go to hospital.',
        'words' => 'dust insect chemical splash lime detergent battery acid cleaner red eye burning eye scratch',
        'signs' => [
            'The eye burns, feels gritty and waters',
            'The eye turns red or swells',
            'Hard to open the eye or look at light',
            'Sight is blurred or weaker',
        ],
        'do' => [
            'For a chemical, start pouring clean water at once.',
            'Tilt the head and keep the hurt eye lower than the other.',
            'Hold both eyelids open with your fingers.',
            'Pour a gentle stream from the nose side outwards.',
            'Keep rinsing for at least 20 minutes by the clock.',
            'Then go to a hospital with an eye doctor. Keep rinsing on the way.',
            'If it is only dust or an insect, rinse it out with water.',
        ],
        'dont' => [
            'Do not rub the eye. That harms it more.',
            'Do not take out anything stuck in the eye. Cover it lightly and go to hospital.',
            'Put in nothing but water, no lemon, milk or honey.',
            'Use no drops or ointment unless a doctor says so.',
        ],
        'hospital' => 'After a chemical, go to hospital even if the eye feels better after rinsing. After anything else, go if pain, redness or blurred sight does not get better.',
    ],
    'sources' => [
        'St John Ambulance' => 'https://www.sja.org.uk/first-aid-advice/eye-injury/',
        'NHS 111 Wales' => 'https://111.wales.nhs.uk/encyclopaedia/e/article/eyeinjuries',
        'American Red Cross' => 'https://www.redcross.org/take-a-class/resources/learn-first-aid/eye-injury',
    ],
];
