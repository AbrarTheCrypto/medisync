<?php

return [
    'icon' => 'activity',
    'group' => 'now',
    'call' => true,
    'timer' => 5,                   // minutes, longer than this means 999
    'bn' => [
        'title' => 'খিঁচুনি',
        'line' => 'চেপে ধরবেন না, মুখে কিছু দেবেন না, ঘড়ি দেখে সময় গুনুন।',
        'words' => 'খিচুনি হচ্ছে মৃগী মৃগীরোগ ফিট লাগা ফিট ওঠা ঝাঁকুনি কাঁপুনি মুখে ফেনা জ্বরে খিঁচুনি একলামসিয়া khichuni khicuni khechuni mrigi mirgi fit utha kapuni mukhe fena jore khichuni',
        'signs' => [
            'হঠাৎ পড়ে যায়, ডাকলে সাড়া দেয় না',
            'শরীর শক্ত হয়ে যায়, হাত-পা ঝাঁকুনি দেয়',
            'মুখে লালা বা ফেনা আসে, জিহ্বা কেটে যেতে পারে',
            'কাপড়ে প্রস্রাব হয়ে যেতে পারে',
        ],
        'do' => [
            'ঘড়ি দেখে সময় গোনা শুরু করুন।',
            'আশপাশের শক্ত, ধারালো বা গরম জিনিস সরিয়ে দিন।',
            'মাথার নিচে ভাঁজ করা কাপড় দিন, গলার কাপড় ঢিলা করুন।',
            '৫ মিনিটের বেশি চললে, প্রথমবার হলে বা গর্ভবতী হলে ৯৯৯ এ কল করুন।',
            'জোর না করে কাত করা গেলে কাত করুন, না হলে ঝাঁকুনি থামার পর।',
            'ঝাঁকুনি থামলে শ্বাস দেখুন। শ্বাস না থাকলে সিপিআর শুরু করুন।',
            'পুরো জ্ঞান না ফেরা পর্যন্ত পাশে থাকুন, শান্তভাবে কথা বলুন।',
        ],
        'dont' => [
            'হাত-পা চেপে ধরে থামানোর চেষ্টা করবেন না।',
            'দাঁতের ফাঁকে চামচ, কাপড় বা আঙুল দেবেন না।',
            'জুতা বা পেঁয়াজ শোঁকাবেন না। এতে কোনো কাজ হয় না।',
            'পুরো জ্ঞান ফেরার আগে পানি, খাবার বা ওষুধ দেবেন না।',
        ],
        'hospital' => 'থেমে গেলেও হাসপাতালে নিন, যদি প্রথমবার হয়, আবার হয় বা চোট লাগে। গর্ভবতী, সদ্য মা, ডায়াবেটিস রোগী আর জ্বরের শিশুকেও নিন।',
    ],
    'en' => [
        'title' => 'Seizure (fit)',
        'line' => 'Do not hold the person down, put nothing in the mouth, time it by the clock.',
        'words' => 'epilepsy fits convulsion shaking jerking foam at mouth fever fit eclampsia',
        'signs' => [
            'Falls suddenly and does not answer',
            'Body goes stiff, arms and legs jerk',
            'Saliva or foam at the mouth, the tongue may be bitten',
            'May wet the clothes',
        ],
        'do' => [
            'Look at the clock and start timing.',
            'Move hard, sharp or hot things away.',
            'Put a folded cloth under the head and loosen clothes at the neck.',
            'Call 999 if it passes 5 minutes, is the first one, or the person is pregnant.',
            'If it goes without force, turn to the side, if not, once the jerking stops.',
            'When the jerking stops, check breathing. If there is none, start CPR.',
            'Stay until the person is fully awake and talk calmly.',
        ],
        'dont' => [
            'Do not hold the arms and legs to stop it.',
            'Put no spoon, cloth or finger between the teeth.',
            'Do not let the person smell a shoe or onion. It does not help.',
            'Give no water, food or medicine until fully awake.',
        ],
        'hospital' => 'Go to hospital even when it has stopped if it is the first one, comes again or causes injury. Also take pregnant women, new mothers, people with diabetes and children with fever.',
    ],
    'sources' => [
        'WHO South-East Asia: epilepsy' => 'https://cdn.who.int/media/docs/default-source/mental-health/regional-reports-on-epilepsy/searo_report.pdf',
        'NHS' => 'https://www.nhs.uk/conditions/what-to-do-if-someone-has-a-seizure-fit/',
        'International Red Cross and Red Crescent 2025' => 'https://www.ifrc.org/sites/default/files/2026-03/IFRC%20International%20First%20Aid,%20Resuscitation%20and%20Education%20Guidelines%202025.pdf',
    ],
];
