<?php

// What to do right after a reading. One entry for every group of BloodPressure and BloodSugar.
// again: minutes until the second measurement, or null when there is no hurry
// call:  true shows the signs and the 999 button first, on a red page
// alert: how often the two warning notes sound when it is saved, without it the soft sound of every saved entry is enough
// once:  these lines of "now" are only for the first measurement, 0 is the top line
// The main sources are on the page /rules.

// Signs that need 999. More than one group uses them.
$anytime = [
    'bn' => [
        'বুকে চাপ বা ব্যথা',
        'মুখ বেঁকে যায়, এক হাত অবশ বা কথা জড়ায়',
        'শ্বাসকষ্ট',
        'হঠাৎ অজ্ঞান হয়ে যায়',
    ],
    'en' => [
        'Pressure or pain in the chest',
        'A crooked face, one numb arm or slurred speech',
        'Trouble breathing',
        'Suddenly faints',
    ],
];

$highPressure = [
    'bn' => [
        'বুকে বা পিঠে ব্যথা',
        'শ্বাসকষ্ট',
        'হাত, পা বা মুখ অবশ বা দুর্বল',
        'কথা জড়িয়ে যায় বা হঠাৎ চোখে কম দেখে',
        'প্রচণ্ড মাথাব্যথা, সাথে বমি বা এলোমেলো কথা',
        'গর্ভবতী বা নতুন মায়ের মাথাব্যথা, চোখে ঝাপসা, পেটব্যথা বা মুখ ফোলা',
    ],
    'en' => [
        'Pain in the chest or back',
        'Trouble breathing',
        'A numb or weak arm, leg or face',
        'Slurred speech or sudden trouble seeing',
        'A very bad headache with vomiting or confusion',
        'Pregnant or a new mother: headache, blurred sight, belly pain or a swollen face',
    ],
];

$lowSugar = [
    'bn' => [
        'জ্ঞান নেই বা ডাকলে সাড়া দেয় না',
        'খিঁচুনি',
        'গিলতে পারে না',
        'চিনি দেওয়ার পরও এলোমেলো কথা বলে',
    ],
    'en' => [
        'Not awake or does not answer',
        'A fit',
        'Cannot swallow',
        'Still confused after the sugar',
    ],
];

$highSugar = [
    'bn' => [
        'বারবার বমি',
        'পেটে খুব ব্যথা',
        'ঘন ঘন জোরে শ্বাস বা শ্বাসকষ্ট',
        'মুখে পাকা ফলের মতো মিষ্টি গন্ধ',
        'খুব ঝিমায়, এলোমেলো কথা বলে বা জ্ঞান নেই',
    ],
    'en' => [
        'Vomiting again and again',
        'Strong belly pain',
        'Fast deep breathing or trouble breathing',
        'Breath that smells sweet like ripe fruit',
        'Very drowsy, confused or not awake',
    ],
];

return [

    // Blood pressure in mmHg

    'low' => [
        'again' => 15,
        'once' => [3],
        'call' => false,
        'bn' => [
            'title' => 'প্রেশার কম',
            'now' => [
                'মাথা ঘুরলে বা দুর্বল লাগলে শুয়ে পড়ুন, পায়ের নিচে বালিশ দিন।',
                'গর্ভবতী হলে চিত হয়ে নয়, কাত হয়ে শোবেন।',
                'জ্ঞান ঠিক আছে, হার্ট বা কিডনির রোগ নেই? এক গ্লাস পানি ধীরে ধীরে খান।',
                '১৫ মিনিট পর আবার মাপুন।',
                'শরীর ভালো লাগলে চিন্তা নেই, লক্ষণ ছাড়া কম প্রেশার সাধারণত ক্ষতি করে না।',
            ],
            'home' => [
                'হার্ট বা কিডনির রোগ থাকলে কতটা পানি খাবেন, ডাক্তারকে জিজ্ঞেস করুন।',
                'পাতলা পায়খানা বা বমি হলে খাবার স্যালাইন খান।',
                'অল্প করে কয়েকবার খান, একবারে পেট ভরে নয়।',
                'শোয়া থেকে আগে বসুন, একটু পরে ধীরে দাঁড়ান।',
            ],
            'dont' => [
                'নিজে থেকে বাড়তি লবণ খাবেন না। হার্ট, কিডনি আর হাই প্রেশারের রোগীর ক্ষতি হয়।',
                'প্রেশারের ওষুধ নিজে বন্ধ করবেন না। পরের ডোজের আগে ডাক্তারকে ফোন করুন।',
                'হঠাৎ উঠে দাঁড়াবেন না, খুব গরম পানিতে গোসল করবেন না।',
            ],
            'danger' => [
                'অজ্ঞান, এক মিনিটেও জ্ঞান ফেরে না',
                'এলোমেলো কথা বলে বা খুব ঝিমায়',
                'হাত-পা ঠান্ডা, গা ফ্যাকাশে আর ঘামে ভেজা',
                'বুকে ব্যথা বা শ্বাসকষ্ট',
                'অনেক রক্ত পড়ছে, রক্তবমি বা কালো পায়খানা',
                'ডেঙ্গু রোগীর প্রেশার কমে গেছে',
                'মুখ বা গলা ফুলে গেছে, সারা গায়ে চাকা চাকা দাগ',
            ],
            'later' => 'বারবার কম এলে বা মাথা ঘুরলে সব ওষুধ সাথে নিয়ে ডাক্তার দেখান।',
        ],
        'en' => [
            'title' => 'Low pressure',
            'now' => [
                'Dizzy or weak? Lie down and put a pillow under the legs.',
                'Pregnant? Lie on your side, not on your back.',
                'Fully awake, no heart or kidney disease? Slowly drink a glass of water.',
                'Measure again after 15 minutes.',
                'Feeling well? Do not worry. Low pressure without signs usually does no harm.',
            ],
            'home' => [
                'With heart or kidney disease, ask the doctor how much water is right.',
                'With diarrhoea or vomiting, drink ORS.',
                'Eat small meals more often, not one big meal.',
                'Sit up first, wait a little, then stand up slowly.',
            ],
            'dont' => [
                'Take no extra salt on your own. It harms people with heart disease, kidney disease or high pressure.',
                'Do not stop pressure medicine on your own. Call the doctor before the next dose.',
                'Do not stand up suddenly and do not bathe in very hot water.',
            ],
            'danger' => [
                'Fainted and not awake after one minute',
                'Confused or very drowsy',
                'Cold hands and feet, pale and sweaty skin',
                'Chest pain or trouble breathing',
                'Heavy bleeding, vomiting blood or black stool',
                'A dengue patient whose pressure has dropped',
                'Swollen face or throat, raised itchy spots all over',
            ],
            'later' => 'If it is often low or you feel dizzy, see a doctor and bring all your medicines.',
        ],
    ],

    'normal' => [
        'again' => null,
        'call' => false,
        'bn' => [
            'title' => 'প্রেশার স্বাভাবিক',
            'now' => [
                'এখন কিছু করতে হবে না, প্রেশার ঠিক আছে।',
                'প্রেশারের ওষুধ থাকলে আগের নিয়মেই খান।',
            ],
            'home' => [
                'সারা দিনে সব খাবার মিলিয়ে এক চা চামচের কম লবণ খান।',
                'সপ্তাহে ৫ দিন ৩০ মিনিট করে হাঁটুন।',
                'রোজ শাকসবজি আর ফল খান।',
            ],
            'dont' => [
                'প্রেশার ঠিক আছে দেখে ওষুধ বন্ধ করবেন না।',
                'সিগারেট, বিড়ি, জর্দা বা গুল খাবেন না।',
            ],
            'danger' => $anytime['bn'],
            'later' => 'ওষুধ না চললে বছরে অন্তত একবার মাপুন, ওষুধ চললে ডাক্তার যেমন বলেছেন।',
        ],
        'en' => [
            'title' => 'Normal pressure',
            'now' => [
                'Nothing to do now, the pressure is fine.',
                'If you take pressure medicine, go on as before.',
            ],
            'home' => [
                'Eat less than one teaspoon of salt a day, all food together.',
                'Walk 30 minutes on 5 days of the week.',
                'Eat vegetables and fruit every day.',
            ],
            'dont' => [
                'Do not stop the medicine because the number is good.',
                'No cigarettes, bidi, jarda or gul.',
            ],
            'danger' => $anytime['en'],
            'later' => 'Without medicine measure at least once a year, with medicine as often as the doctor said.',
        ],
    ],

    'raised' => [
        'again' => null,
        'call' => false,
        'bn' => [
            'title' => 'প্রেশার একটু বেশি',
            'now' => [
                'এটা এখনো হাই প্রেশার নয়, তবে স্বাভাবিকের চেয়ে একটু বেশি।',
                'চা, সিগারেট বা ব্যায়ামের পরে মেপে থাকলে ৩০ মিনিট পর আবার মাপুন।',
                'নিয়মিত ওষুধ থাকলে আগের মতোই খান।',
            ],
            'home' => [
                'সারা দিনে সব খাবার মিলিয়ে এক চা চামচের কম লবণ খান।',
                'সপ্তাহে ৫ দিন ৩০ মিনিট করে জোরে হাঁটুন।',
                'রোজ শাকসবজি আর ফল খান।',
                'ওজন বেশি হলে একটু একটু করে কমান।',
            ],
            'dont' => [
                'নিজে থেকে প্রেশারের ওষুধ শুরু করবেন না।',
                'পাতে আলগা লবণ নেবেন না।',
                'সিগারেট, বিড়ি, জর্দা বা গুল খাবেন না।',
            ],
            'danger' => $anytime['bn'],
            'later' => 'এক সপ্তাহ রোজ সকালে ও সন্ধ্যায় মাপুন, এমনই থাকলে ডাক্তারকে দেখান।',
        ],
        'en' => [
            'title' => 'Slightly raised pressure',
            'now' => [
                'This is not high pressure yet, but a little above normal.',
                'Measured after tea, a cigarette or exercise? Measure again after 30 minutes.',
                'If you take regular medicine, go on as before.',
            ],
            'home' => [
                'Eat less than one teaspoon of salt a day, all food together.',
                'Walk fast for 30 minutes on 5 days of the week.',
                'Eat vegetables and fruit every day.',
                'If you are overweight, lose a little at a time.',
            ],
            'dont' => [
                'Do not start pressure medicine on your own.',
                'Put no extra salt on your plate.',
                'No cigarettes, bidi, jarda or gul.',
            ],
            'danger' => $anytime['en'],
            'later' => 'Measure every morning and evening for a week and show a doctor if it stays like this.',
        ],
    ],

    'high1' => [
        'again' => 15,
        'once' => [0, 1, 2, 3, 4],
        'call' => false,
        'bn' => [
            'title' => 'প্রেশার বেশি, ধাপ ১',
            'now' => [
                'চেয়ারে হেলান দিয়ে চুপচাপ বসুন, দুই পা মেঝেতে রাখুন।',
                'প্রস্রাবের চাপ থাকলে আগে সেরে আসুন।',
                'এই সময়ে চা বা সিগারেট নয়, কথাও নয়।',
                '১৫ মিনিট পর আবার মাপুন।',
                'মাপার সময় হাত টেবিলে রাখুন, হাতে বাঁধা কাপড়টা থাকবে বুকের সমান উঁচুতে।',
            ],
            'home' => [
                'রোজকার ওষুধ ঠিক সময়ে, ঠিক মাত্রায় খান।',
                'আজ আলগা লবণ, আচার, চিপস আর শুঁটকি বাদ দিন।',
                'শরীর ভালো লাগলে ৩০ মিনিট হাঁটুন, সপ্তাহে ৫ দিন।',
            ],
            'dont' => [
                'নিজে থেকে বাড়তি ট্যাবলেট খাবেন না।',
                'ওষুধ বাদ দিয়ে তেঁতুলের পানি বা লেবু খাবেন না।',
                'ডাক্তারকে না জিজ্ঞেস করে আইবুপ্রোফেন বা ডাইক্লোফেনাক খাবেন না, প্রেশার বাড়তে পারে।',
            ],
            'danger' => $highPressure['bn'],
            'later' => '৭ দিন রোজ সকালে ও সন্ধ্যায় মাপুন, তারপর ডাক্তারকে সংখ্যাগুলো দেখান।',
        ],
        'en' => [
            'title' => 'High pressure, stage 1',
            'now' => [
                'Sit quietly and lean back, both feet on the floor.',
                'If you need the toilet, go first.',
                'No tea and no cigarette in this time, and no talking.',
                'Measure again after 15 minutes.',
                'Rest the arm on a table, with the cuff as high as the heart.',
            ],
            'home' => [
                'Take your daily medicine on time and in the right dose.',
                'Today leave out extra salt, pickles, chips and dried fish.',
                'If you feel well, walk 30 minutes, 5 days a week.',
            ],
            'dont' => [
                'Take no extra tablet on your own.',
                'Do not take tamarind water or lemon instead of the medicine.',
                'Take no ibuprofen or diclofenac without asking a doctor, they can raise the pressure.',
            ],
            'danger' => $highPressure['en'],
            'later' => 'Measure every morning and evening for 7 days, then show the numbers to a doctor.',
        ],
    ],

    'high2' => [
        'again' => 15,
        'once' => [0, 1],
        'call' => false,
        'alert' => 1,
        'bn' => [
            'title' => 'প্রেশার বেশি, ধাপ ২',
            'now' => [
                'চেয়ারে হেলান দিয়ে চুপচাপ বসুন, কথা বলবেন না।',
                '১৫ মিনিট পর আবার মাপুন।',
                'গর্ভবতী, বা ৬ সপ্তাহের মধ্যে বাচ্চা হয়েছে? আজই হাসপাতালে যান।',
                'দ্বিতীয়বারও ওপরেরটা ১৭০ বা নিচেরটা ১১০ ছুঁলে বা ছাড়ালে আজই ডাক্তার দেখান।',
            ],
            'home' => [
                'রোজকার ওষুধ ঠিক সময়ে, ঠিক মাত্রায় খান।',
                'ওষুধ বাদ পড়ে থাকলে কী করবেন, ডাক্তারকে ফোন করে জেনে নিন।',
                'আজ আলগা লবণ, আচার, চিপস আর শুঁটকি বাদ দিন।',
                'আজ বিশ্রাম নিন, ভারী কাজ নয়।',
            ],
            'dont' => [
                'নিজে থেকে বাড়তি ট্যাবলেট খাবেন না। প্রেশার হঠাৎ কমলে স্ট্রোক হতে পারে।',
                'ওষুধ বাদ দিয়ে তেঁতুলের পানি বা লেবু খাবেন না।',
                'ডাক্তারকে না জিজ্ঞেস করে আইবুপ্রোফেন বা ডাইক্লোফেনাক খাবেন না, প্রেশার বাড়তে পারে।',
            ],
            'danger' => $highPressure['bn'],
            'later' => '৭ দিন রোজ সকালে ও সন্ধ্যায় মাপুন, আর এই সপ্তাহেই ডাক্তার দেখান।',
        ],
        'en' => [
            'title' => 'High pressure, stage 2',
            'now' => [
                'Sit quietly, lean back and do not talk.',
                'Measure again after 15 minutes.',
                'Pregnant, or a baby in the last 6 weeks? Go to hospital today.',
                'Upper number still 170 or more, or lower 110 or more? See a doctor today.',
            ],
            'home' => [
                'Take your daily medicine on time and in the right dose.',
                'Missed a dose? Call the doctor and ask what to do.',
                'Today leave out extra salt, pickles, chips and dried fish.',
                'Rest today, no heavy work.',
            ],
            'dont' => [
                'Take no extra tablet on your own. A sudden drop can cause a stroke.',
                'Do not take tamarind water or lemon instead of the medicine.',
                'Take no ibuprofen or diclofenac without asking a doctor, they can raise the pressure.',
            ],
            'danger' => $highPressure['en'],
            'later' => 'Measure every morning and evening for 7 days and see a doctor this week.',
        ],
    ],

    'severe' => [
        'again' => 5,
        'once' => [2, 3],
        'call' => true,
        'alert' => 3,
        'bn' => [
            'title' => 'প্রেশার বিপজ্জনক রকম বেশি',
            'now' => [
                'বিপদের একটা লক্ষণও থাকলে অপেক্ষা নয়, এখনই ৯৯৯ এ কল করুন।',
                'গর্ভবতী, বা ৬ সপ্তাহের মধ্যে বাচ্চা হয়েছে? লক্ষণ ছাড়াও এখনই হাসপাতালে যান।',
                'এসব না হলে বসে পড়ুন, ৫ মিনিট চুপচাপ থাকুন।',
                '৫ মিনিট পর আবার মাপুন।',
                'দ্বিতীয়বারও ওপরেরটা ১৮০ বা নিচেরটা ১২০ ছাড়ালে আজই ডাক্তারের কাছে বা হাসপাতালে যান।',
            ],
            'home' => [
                'একা থাকবেন না, পাশে কাউকে ডাকুন।',
                'ওষুধ বাদ পড়ে থাকলে কী করবেন, ডাক্তারকে ফোন করে জেনে নিন।',
                'সব ওষুধ আর প্রেশারের খাতা গুছিয়ে রাখুন, ডাক্তার দেখবেন।',
            ],
            'dont' => [
                'প্রেশার নামাতে নিজে থেকে বাড়তি ট্যাবলেট খাবেন না, জিভের নিচেও দেবেন না। স্ট্রোক হতে পারে।',
                'তেঁতুলের পানি বা লেবু খেয়ে সময় নষ্ট করবেন না।',
                'নিজে গাড়ি বা মোটরসাইকেল চালিয়ে হাসপাতালে যাবেন না।',
            ],
            'danger' => $highPressure['bn'],
            'later' => 'এরপর রোজ সকালে ও সন্ধ্যায় মাপুন, আর এক সপ্তাহের মধ্যে আবার ডাক্তার দেখান।',
        ],
        'en' => [
            'title' => 'Dangerously high pressure',
            'now' => [
                'With even one danger sign do not wait, call 999 now.',
                'Pregnant, or a baby in the last 6 weeks? Go to hospital now, even without signs.',
                'None of these? Sit down and stay quiet for 5 minutes.',
                'Measure again after 5 minutes.',
                'Upper number still above 180 or lower above 120? Go to a doctor or hospital today.',
            ],
            'home' => [
                'Do not stay alone, call somebody to your side.',
                'Missed a dose? Call the doctor and ask what to do.',
                'Keep all medicines and your pressure records ready for the doctor.',
            ],
            'dont' => [
                'Take no extra pressure tablet on your own, not even under the tongue. It can cause a stroke.',
                'Do not lose time with tamarind water or lemon.',
                'Do not drive to hospital yourself.',
            ],
            'danger' => $highPressure['en'],
            'later' => 'After that measure every morning and evening and see the doctor again within a week.',
        ],
    ],

    // Blood sugar in mmol/L

    'sugar-very-low' => [
        'again' => 15,
        'call' => true,
        'alert' => 3,
        'bn' => [
            'title' => 'সুগার বিপজ্জনক রকম কম',
            'now' => [
                'জেগে আছে ও গিলতে পারে? এখনই ৪ চা চামচ চিনি আধা গ্লাস পানিতে গুলে খাওয়ান।',
                'জ্ঞান নেই বা গিলতে পারে না? মুখে কিছু দেবেন না, ৯৯৯ এ কল করুন।',
                'অজ্ঞান হলে কাত করে শুইয়ে দিন, শ্বাস চলছে কি না দেখুন।',
                '১৫ মিনিট পর আবার মাপুন। ৪ এর নিচে থাকলে আবার চিনি দিন।',
                'তিনবার দিয়েও ৪ এর নিচে থাকলে হাসপাতালে নিন।',
            ],
            'home' => [
                'গ্লুকোজ থাকলে সেটাই সবচেয়ে ভালো। অ্যাকারবোজ ট্যাবলেট খেলে শুধু গ্লুকোজ দিন।',
                'চিনি না থাকলে আধা গ্লাস ফলের রস, সাধারণ কোমল পানীয় বা ৩টা খেজুর দিন।',
                'চকলেট দেরিতে কাজ করে, কারণ তাতে চর্বি আছে। আগে চিনি দিন, পরে চকলেট।',
                'সুগার ৪ এর ওপরে উঠলে ভাত, রুটি বা বিস্কুট খাওয়ান।',
            ],
            'dont' => [
                'ডায়েট বা চিনি ছাড়া কোমল পানীয় দেবেন না, তাতে সুগার বাড়ে না।',
                'একা রাখবেন না। সুগার ঠিক হওয়ার পরও এক ঘণ্টা গাড়ি চালাতে দেবেন না।',
                'রোজার কারণে দেরি করবেন না, এখনই রোজা ভাঙান।',
            ],
            'danger' => $lowSugar['bn'],
            'later' => 'আজই ডাক্তারকে জানান আর দুই দিন বারবার মাপুন, সুগার আবার কমতে পারে।',
        ],
        'en' => [
            'title' => 'Dangerously low sugar',
            'now' => [
                'Awake and able to swallow? Give 4 teaspoons of sugar in half a glass of water now.',
                'Not awake or cannot swallow? Give nothing by mouth, call 999.',
                'Lay an unconscious person on the side and check the breathing.',
                'Measure again after 15 minutes. Below 4? Give the same sugar again.',
                'Still below 4 after three times? Go to hospital.',
            ],
            'home' => [
                'Glucose powder is best. With acarbose tablets give only glucose.',
                'No sugar at hand? Give half a glass of juice or normal soft drink, or 3 dates.',
                'Chocolate works more slowly because of the fat. Give sugar first, chocolate later.',
                'Once the sugar is above 4, give rice, bread or biscuits.',
            ],
            'dont' => [
                'Give no diet or sugar free drink, it does not raise the sugar.',
                'Do not leave the person alone. No driving for one hour, even when the sugar is normal again.',
                'Do not wait because of a fast, break it now.',
            ],
            'danger' => $lowSugar['en'],
            'later' => 'Tell the doctor today and measure often for two days, because the sugar can drop again.',
        ],
    ],

    'sugar-low' => [
        'again' => 15,
        'call' => false,
        'alert' => 1,
        'bn' => [
            'title' => 'সুগার কমে গেছে',
            'now' => [
                '৪ চা চামচ চিনি বা গ্লুকোজ আধা গ্লাস পানিতে গুলে এখনই খান।',
                'রোজা রাখলে এখনই ভাঙুন।',
                '১৫ মিনিট বসে থাকুন, তারপর আবার মাপুন।',
                'তখনো ৪ এর নিচে থাকলে আবার একই পরিমাণ খান।',
                'তিনবারেও ৪ এর ওপরে না উঠলে হাসপাতালে যান।',
            ],
            'home' => [
                'গ্লুকোজ থাকলে সেটাই সবচেয়ে ভালো। অ্যাকারবোজ ট্যাবলেট খেলে শুধু গ্লুকোজ খান।',
                'চিনি না থাকলে আধা গ্লাস ফলের রস, সাধারণ কোমল পানীয় বা ৩টা খেজুর খান।',
                'চকলেট দেরিতে কাজ করে, কারণ তাতে চর্বি আছে। আগে চিনি, পরে চকলেট।',
                'সুগার ৪ এর ওপরে উঠলে ভাত, রুটি বা বিস্কুট খান।',
            ],
            'dont' => [
                'ডায়েট বা চিনি ছাড়া কোমল পানীয় খাবেন না, তাতে সুগার বাড়ে না।',
                'এখন হাঁটতে বের হবেন না, একাও থাকবেন না।',
                'সুগার ঠিক হওয়ার পরও এক ঘণ্টা গাড়ি বা মোটরসাইকেল চালাবেন না।',
            ],
            'danger' => $lowSugar['bn'],
            'later' => 'কেন কমল লিখে রাখুন আর ডাক্তারকে জানান, ওষুধের মাত্রা বদলাতে হতে পারে।',
        ],
        'en' => [
            'title' => 'Low sugar',
            'now' => [
                'Stir 4 teaspoons of sugar or glucose into half a glass of water and drink it now.',
                'Fasting? Break the fast now.',
                'Stay seated for 15 minutes, then measure again.',
                'Still below 4? Take the same amount again.',
                'Not above 4 after three times? Go to hospital.',
            ],
            'home' => [
                'Glucose powder is best. With acarbose tablets take only glucose.',
                'No sugar at hand? Take half a glass of juice or normal soft drink, or 3 dates.',
                'Chocolate works more slowly because of the fat. Sugar first, chocolate later.',
                'Once the sugar is above 4, eat rice, bread or biscuits.',
            ],
            'dont' => [
                'Take no diet or sugar free drink, it does not raise the sugar.',
                'Do not go out for a walk now and do not stay alone.',
                'Do not drive for one hour, even when the sugar is back to normal.',
            ],
            'danger' => $lowSugar['en'],
            'later' => 'Write down why it dropped and tell the doctor, the dose may need a change.',
        ],
    ],

    'sugar-normal' => [
        'again' => null,
        'call' => false,
        'bn' => [
            'title' => 'সুগার টার্গেটের মধ্যে',
            'now' => [
                'এখন কিছু করতে হবে না।',
                'ওষুধ বা ইনসুলিন আগের নিয়মেই নিন।',
                'গর্ভবতী? খালি পেটে ৫.৩ বা খাওয়ার ২ ঘণ্টা পর ৬.৭ ছাড়ালে ডাক্তারকে জানান।',
            ],
            'home' => [
                'সময়মতো খান, কোনো বেলা বাদ দেবেন না।',
                'প্লেটের অর্ধেক সবজি আর সিকি ভাগ ভাত বা রুটি রাখুন।',
                'সপ্তাহে ৫ দিন ৩০ মিনিট করে হাঁটুন।',
            ],
            'dont' => [
                'সুগার ঠিক আছে দেখে ওষুধ বা ইনসুলিন বন্ধ করবেন না।',
            ],
            'danger' => $anytime['bn'],
            'later' => 'ডায়াবেটিস ধরা পড়েনি, কিন্তু খালি পেটে ৬.১ বা তার বেশি হলে ল্যাবে পরীক্ষা করান।',
        ],
        'en' => [
            'title' => 'Sugar in the target',
            'now' => [
                'Nothing to do now.',
                'Take tablets or insulin as before.',
                'Pregnant? Tell the doctor if it is above 5.3 fasting or 6.7 two hours after a meal.',
            ],
            'home' => [
                'Eat on time and skip no meal.',
                'Fill half the plate with vegetables and a quarter with rice or bread.',
                'Walk 30 minutes on 5 days of the week.',
            ],
            'dont' => [
                'Do not stop tablets or insulin because the number is good.',
            ],
            'danger' => $anytime['en'],
            'later' => 'No diabetes found so far, but 6.1 or more on an empty stomach? Have a lab test.',
        ],
    ],

    'sugar-high' => [
        'again' => 240,
        'call' => false,
        'bn' => [
            'title' => 'সুগার বেশি',
            'now' => [
                'হাত সাবান দিয়ে ধুয়ে মুছে আরেকবার মাপুন। আঙুলে মিষ্টি লেগে থাকলে ভুল আসে।',
                'এক গ্লাস পানি খান।',
                'আজকের ওষুধ বা ইনসুলিন নেওয়া হয়েছে কি না দেখুন।',
                '৪ ঘণ্টা পর আবার মাপুন, রাতে হলে সকালে খালি পেটে।',
                'গর্ভবতী হলে আজই ডাক্তারকে ফোন করুন।',
            ],
            'home' => [
                'ভালো লাগলে ২০ মিনিট হাঁটুন। সুগার ১৩ এর বেশি হলে হাঁটা নয়, বিশ্রাম।',
                'পরের বেলায় ভাত বা রুটি একটু কম, শাকসবজি বেশি খান।',
                'পিপাসা পেলে পানি খান, শরবত বা মিষ্টি চা নয়।',
            ],
            'dont' => [
                'নিজে থেকে বাড়তি ইনসুলিন বা ট্যাবলেট নেবেন না।',
                'সুগার কমাতে না খেয়ে থাকবেন না।',
                'ওষুধ বাদ দিয়ে করলার রস, মেথি বা ভেষজ খাবেন না।',
            ],
            'danger' => $highSugar['bn'],
            'later' => 'কয়েক দিন ধরে বেশি থাকলে, বা ডায়াবেটিস আগে ধরা না পড়লে, ডাক্তার দেখান।',
        ],
        'en' => [
            'title' => 'High sugar',
            'now' => [
                'Wash and dry the hands, then measure once more. Sugar on the finger gives a wrong number.',
                'Drink a glass of water.',
                'Check if the tablets or the insulin for today were taken.',
                'Measure again after 4 hours. If that is at night, measure in the morning before food.',
                'Pregnant? Call a doctor today.',
            ],
            'home' => [
                'If you feel well, walk for 20 minutes. Above 13 do not walk, rest.',
                'At the next meal take a little less rice or bread and more vegetables.',
                'When thirsty drink water, no sherbet and no sweet tea.',
            ],
            'dont' => [
                'Take no extra insulin or tablet on your own.',
                'Do not go without food to bring the sugar down.',
                'Do not take bitter gourd juice, fenugreek or herbs instead of the medicine.',
            ],
            'danger' => $highSugar['en'],
            'later' => 'See a doctor if it stays high for some days or if diabetes was never found before.',
        ],
    ],

    'sugar-very-high' => [
        'again' => 120,
        'call' => false,
        'alert' => 1,
        'bn' => [
            'title' => 'সুগার খুব বেশি',
            'now' => [
                'হাত সাবান দিয়ে ধুয়ে মুছে এখনই আরেকবার মাপুন।',
                'এক গ্লাস পানি খান। হার্ট বা কিডনির রোগ না থাকলে প্রতি ঘণ্টায় আরেক গ্লাস।',
                'আজই ডাক্তারকে ফোন করুন। না পেলে ১৬২৬৩ এ কল করুন।',
                'গর্ভবতী হলে আজই হাসপাতালে যান।',
                '২ ঘণ্টা পর আবার মাপুন। ৬ ঘণ্টা ধরে ১৪ এর বেশি থাকলে হাসপাতালে যান।',
            ],
            'home' => [
                'আজ বিশ্রাম নিন, জোরে হাঁটা বা ভারী কাজ নয়।',
                'কিটোন মাপার কাঠি থাকলে প্রস্রাব পরীক্ষা করুন। কিটোন পেলে হাসপাতালে যান।',
                'সময়মতো খান, তবে মিষ্টি, কোমল পানীয় আর ফলের রস বাদ দিন।',
                'ওষুধ বা ইনসুলিন বাদ পড়ে থাকলে ডাক্তারকে সেটাও বলুন।',
            ],
            'dont' => [
                'ডাক্তারের বলা মাত্রার বেশি ইনসুলিন নেবেন না। সুগার হঠাৎ খুব কমে যেতে পারে।',
                'খেতে না পারলেও ইনসুলিন নিজে থেকে বন্ধ করবেন না।',
                'ওষুধ বাদ দিয়ে করলার রস, মেথি বা ভেষজ খাবেন না।',
            ],
            'danger' => $highSugar['bn'],
            'later' => 'রোজ খালি পেটে ও খাওয়ার ২ ঘণ্টা পর মাপুন, আর এই সপ্তাহেই ডাক্তার দেখান।',
        ],
        'en' => [
            'title' => 'Very high sugar',
            'now' => [
                'Wash and dry the hands and measure once more now.',
                'Drink a glass of water. No heart or kidney disease? Drink one more every hour.',
                'Call your doctor today. No answer? Call 16263.',
                'Pregnant? Go to hospital today.',
                'Measure again after 2 hours. Above 14 for 6 hours? Go to hospital.',
            ],
            'home' => [
                'Rest today, no fast walking and no heavy work.',
                'If you have ketone strips, test the urine. With ketones go to hospital.',
                'Eat on time, but leave out sweets, soft drinks and fruit juice.',
                'If you missed tablets or insulin, tell the doctor that too.',
            ],
            'dont' => [
                'Take no more insulin than the doctor said. The sugar can suddenly drop too low.',
                'Do not stop insulin on your own, even when you cannot eat.',
                'Do not take bitter gourd juice, fenugreek or herbs instead of the medicine.',
            ],
            'danger' => $highSugar['en'],
            'later' => 'Measure every day before food and 2 hours after a meal, and see a doctor this week.',
        ],
    ],

    'sugar-danger' => [
        'again' => 120,
        'call' => true,
        'alert' => 3,
        'bn' => [
            'title' => 'সুগার বিপজ্জনক রকম বেশি',
            'now' => [
                'বিপদের একটা লক্ষণও থাকলে অপেক্ষা নয়, এখনই ৯৯৯ এ কল করুন।',
                'গর্ভবতী, শিশু বা টাইপ ১ ডায়াবেটিস হলে লক্ষণ ছাড়াও এখনই হাসপাতালে যান।',
                'এসব না হলে হাত ধুয়ে মুছে এখনই আরেকবার মাপুন।',
                'এখনই ডাক্তারকে ফোন করুন। না পেলে ১৬২৬৩ এ কল করুন।',
                '২ ঘণ্টা পর আবার মাপুন। তখনো ১৬.৭ এর বেশি থাকলে হাসপাতালে যান।',
            ],
            'home' => [
                'জ্ঞান ঠিক থাকলে এক গ্লাস পানি খান, হার্ট বা কিডনির রোগ না থাকলে প্রতি ঘণ্টায়।',
                'রোজা রাখলে এখনই ভাঙুন।',
                'কিটোন মাপার কাঠি থাকলে প্রস্রাব পরীক্ষা করুন। কিটোন পেলে হাসপাতালে যান।',
                'একা থাকবেন না, সব ওষুধ আর সুগারের খাতা গুছিয়ে রাখুন।',
            ],
            'dont' => [
                'ডাক্তারের বলা মাত্রার বেশি ইনসুলিন নেবেন না। সুগার হঠাৎ খুব কমে যেতে পারে।',
                'খেতে না পারলেও ইনসুলিন নিজে থেকে বন্ধ করবেন না।',
                'নিজে গাড়ি বা মোটরসাইকেল চালিয়ে হাসপাতালে যাবেন না।',
            ],
            'danger' => $highSugar['bn'],
            'later' => 'সুগার কমলেও দুই দিনের মধ্যে ডাক্তার দেখান, কেন এত বাড়ল জেনে নিন।',
        ],
        'en' => [
            'title' => 'Dangerously high sugar',
            'now' => [
                'With even one danger sign do not wait, call 999 now.',
                'Pregnant, a child, or type 1 diabetes? Go to hospital now, even without signs.',
                'None of these? Wash and dry the hands and measure once more now.',
                'Call your doctor now. No answer? Call 16263.',
                'Measure again after 2 hours. Still above 16.7? Go to hospital.',
            ],
            'home' => [
                'If fully awake drink a glass of water, every hour if there is no heart or kidney disease.',
                'Fasting? Break the fast now.',
                'If you have ketone strips, test the urine. With ketones go to hospital.',
                'Do not stay alone, and keep all medicines and your sugar records ready.',
            ],
            'dont' => [
                'Take no more insulin than the doctor said. The sugar can suddenly drop too low.',
                'Do not stop insulin on your own, even when you cannot eat.',
                'Do not drive to hospital yourself.',
            ],
            'danger' => $highSugar['en'],
            'later' => 'Even if it comes down, see a doctor within two days and find out why it went so high.',
        ],
    ],
];
