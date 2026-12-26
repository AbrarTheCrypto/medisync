<?php

return [
    'icon' => 'wind',
    'group' => 'now',
    'call' => true,
    'timer' => 10,                  // minutes until the inhaler may be used again
    'bn' => [
        'title' => 'হাঁপানির টান',
        'line' => 'সোজা করে বসিয়ে ইনহেলার দিন, আর ইনহেলার না থাকলে দেরি না করে হাসপাতালে নিন।',
        'words' => 'শ্বাসকষ্ট শ্বাস কষ্ট শ্বাস নিতে পারছে না দম নিতে কষ্ট অ্যাজমা এজমা ইনহেলার বুকে শোঁ শোঁ বুক চেপে আসা shash kosto shashkosto sashkosto hapani hapanir tan ajma azma asthma dom nite kosto',
        'signs' => [
            'শ্বাস নিতে কষ্ট, বুক চেপে আসে',
            'শ্বাসে শোঁ শোঁ শব্দ, বারবার কাশি',
            'এক দমে পুরো কথা বলতে পারে না',
            'ঠোঁট বা নখ নীলচে হয়, খুব ক্লান্ত হয়ে পড়ে',
        ],
        'do' => [
            'সোজা করে বসান, গলার কাপড় ঢিলা করুন।',
            'ধোঁয়া বা ধুলা থেকে সরিয়ে খোলা বাতাসে নিন।',
            'ইনহেলার না থাকলে এখনই ৯৯৯ এ কল করুন বা হাসপাতালে নিন।',
            'শ্বাসকষ্ট কমানোর সালবিউটামল ইনহেলার (সাধারণত নীল) ঝাঁকিয়ে ১ চাপ দিন, স্পেসার থাকলে লাগান।',
            '৩০ থেকে ৬০ সেকেন্ড পরপর ১ চাপ দিন, মোট ১০ চাপের বেশি নয়।',
            'অবস্থা খারাপ হলে বা ১০ চাপেও না কমলে ৯৯৯ এ কল করুন।',
            '১০ মিনিটেও সাহায্য না এলে আবার একইভাবে ১ চাপ করে দিন।',
        ],
        'dont' => [
            'শুইয়ে দেবেন না। বসে থাকলে শ্বাস নেওয়া সহজ হয়।',
            'একা রেখে যাবেন না। টান হঠাৎ বেড়ে যেতে পারে।',
            'ডাক্তার আলাদা নিয়ম লিখে দিলে তার বেশি ইনহেলার দেবেন না।',
        ],
        'hospital' => 'টান কমে গেলেও ২ দিনের মধ্যে ডাক্তার দেখান, যেন আবার না হয়।',
    ],
    'en' => [
        'title' => 'Asthma attack',
        'line' => 'Sit upright and use the inhaler, and without an inhaler go to hospital at once.',
        'words' => 'breathless short of breath wheeze wheezing inhaler puffer tight chest breathing trouble',
        'signs' => [
            'Hard to breathe, tight chest',
            'Whistling breath, cough again and again',
            'Cannot finish a sentence in one breath',
            'Lips or nails turn blue, gets very tired',
        ],
        'do' => [
            'Sit the person upright and loosen clothes at the neck.',
            'Move away from smoke or dust into fresh air.',
            'Without an inhaler, call 999 now or go to hospital.',
            'Shake the salbutamol reliever inhaler (often blue), give 1 puff, with a spacer if possible.',
            'Give 1 puff every 30 to 60 seconds, no more than 10 in all.',
            'Call 999 if it gets worse or 10 puffs do not help.',
            'If no help comes in 10 minutes, give single puffs again in the same way.',
        ],
        'dont' => [
            'Do not lay the person down. Sitting makes breathing easier.',
            'Do not leave the person alone. It can get worse suddenly.',
            'If the doctor wrote another limit, do not give more than that.',
        ],
        'hospital' => 'See a doctor within 2 days even when it has passed, so that it does not come back.',
    ],
    'sources' => [
        'NHS' => 'https://www.nhs.uk/conditions/asthma/asthma-attack/',
        'British Red Cross' => 'https://www.redcross.org.uk/first-aid/learn-first-aid/asthma-attack',
        'International Red Cross and Red Crescent 2025' => 'https://www.ifrc.org/sites/default/files/2026-03/IFRC%20International%20First%20Aid,%20Resuscitation%20and%20Education%20Guidelines%202025.pdf',
    ],
];
