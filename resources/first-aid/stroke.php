<?php

return [
    'icon' => 'brain',
    'group' => 'now',               // now: minutes count, home: can be looked after at home first, daily: habits
    'call' => true,                 // shows the big red 999 button on top
    'bn' => [
        'title' => 'স্ট্রোক',
        'line' => 'মুখ বেঁকে গেলে, এক হাত ঝুলে পড়লে বা কথা জড়িয়ে গেলে এক মিনিটও দেরি নয়।',
        'words' => 'মুখ বাঁকা মুখ বেঁকে কথা জড়িয়ে প্যারালাইসিস কথা জড়ানো কথা বলতে পারছে না হাত অবশ স্টোক brain stroke',
        'signs' => [
            'হাসতে বললে মুখের এক পাশ ঝুলে থাকে',
            'দুই হাত তুলতে বললে একটা নেমে যায়',
            'কথা জড়িয়ে যায়, সহজ কথাও বলতে পারে না',
            'হঠাৎ চোখে কম দেখে, হাঁটতে গিয়ে টলে যায়',
            'হঠাৎ প্রচণ্ড মাথাব্যথা, কোনো কারণ বোঝা যায় না',
        ],
        'do' => [
            'এখনই ৯৯৯ এ কল করে অ্যাম্বুলেন্স চান।',
            'কখন শুরু হয়েছে, ঘড়ি দেখে সময়টা লিখে রাখুন। চিকিৎসা এই সময়ের ওপর নির্ভর করে।',
            'সিটি স্ক্যান আছে এমন হাসপাতালে নিন।',
            'আরামে বসান বা শোয়ান, গলার কাপড় ঢিলা করুন। ঝিমিয়ে পড়লে বা বমি করলে কাত করুন।',
            'শ্বাস বন্ধ হয়ে গেলে সিপিআর শুরু করুন।',
        ],
        'dont' => [
            'খাবার, পানি বা কোনো ওষুধ মুখে দেবেন না। গলায় আটকে যেতে পারে।',
            'অ্যাসপিরিন দেবেন না। রক্তক্ষরণের স্ট্রোক হলে এতে ক্ষতি বাড়তে পারে।',
            'নিজে নিজে ঠিক হয়ে যাবে ভেবে বসে থাকবেন না। লক্ষণ চলে গেলেও হাসপাতালে নিন।',
        ],
    ],
    'en' => [
        'title' => 'Stroke',
        'line' => 'A crooked face, one arm that drops or slurred speech: do not lose a minute.',
        'words' => 'cannot speak paralysis face droop slurred speech weak arm',
        'signs' => [
            'One side of the face hangs when smiling',
            'One arm sinks when both are raised',
            'Speech is slurred, simple words do not come',
            'Sudden trouble seeing or walking',
            'Sudden very bad headache with no known cause',
        ],
        'do' => [
            'Call 999 now and ask for an ambulance.',
            'Look at the clock and write down when it began. The treatment depends on it.',
            'Go to a hospital that has a CT scanner.',
            'Sit or lay the person comfortably, loosen tight clothes. If drowsy or vomiting, turn on the side.',
            'If breathing stops, start CPR.',
        ],
        'dont' => [
            'Give no food, water or medicine by mouth. It can block the throat.',
            'Give no aspirin. In a stroke with bleeding it can make things worse.',
            'Do not wait for it to pass. Go to hospital even when the signs are gone.',
        ],
    ],
    'sources' => [
        'American Stroke Association' => 'https://www.stroke.org/en/about-stroke/stroke-symptoms',
        'American Stroke Association: aspirin' => 'https://www.stroke.org/en/life-after-stroke/preventing-another-stroke/aspirin-and-stroke',
        'St John Ambulance' => 'https://www.sja.org.uk/first-aid-advice/stroke/',
    ],
];
