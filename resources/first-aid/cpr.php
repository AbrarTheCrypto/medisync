<?php

return [
    'icon' => 'heart-pulse',
    'group' => 'now',
    'call' => true,
    'beat' => 110,                  // pushes per minute for the beat button, the guideline says 100 to 120
    'bn' => [
        'title' => 'সিপিআর',
        'line' => 'ডাকলে সাড়া নেই, স্বাভাবিক শ্বাসও নেই, তাহলে এখনই বুকে চাপ দেওয়া শুরু করুন।',
        'words' => 'বুকে চাপ মুখে শ্বাস শ্বাস বন্ধ শ্বাস নিচ্ছে না দম বন্ধ নিশ্বাস নেই হার্ট বন্ধ cpr sipiar si pi ar buke chap dom bondho shash nei nishash bondho heart bondho cardiac arrest',
        'signs' => [
            'ডাকলে বা কাঁধে নাড়া দিলে সাড়া দেয় না',
            'বুক ওঠানামা করে না',
            'শুধু মাঝে মাঝে খাবি খায়, এটা স্বাভাবিক শ্বাস নয়',
        ],
        'do' => [
            'কাঁধে নাড়া দিয়ে জোরে ডাকুন। ১০ সেকেন্ডের মধ্যে শ্বাস আছে কি না দেখুন।',
            'কাউকে ৯৯৯ এ কল করতে বলুন। একা থাকলে নিজে কল করে স্পিকারে রাখুন।',
            'শক্ত জায়গায় চিত করে শোয়ান। বুকের মাঝখানে তালুর গোড়া, তার ওপর অন্য হাত রাখুন।',
            'অন্তত ২ ইঞ্চি (৫ থেকে ৬ সেন্টিমিটার) গভীর চাপ দিন, মিনিটে ১০০ থেকে ১২০ বার।',
            'শেখা থাকলে ৩০ চাপের পর মাথা পেছনে হেলিয়ে, নাক চেপে ২ বার মুখে শ্বাস দিন।',
            '১ বছরের বেশি শিশু: এক বা দুই হাতে ২ ইঞ্চি চাপুন। শ্বাস দেওয়া খুব জরুরি।',
            '১ বছরের কম শিশু: দুই বুড়ো আঙুলে দেড় ইঞ্চি চাপুন। নাক-মুখ মুখে নিয়ে শ্বাস দিন।',
        ],
        'dont' => [
            'নাড়ি খুঁজে সময় নষ্ট করবেন না। সাড়া আর স্বাভাবিক শ্বাস না থাকলেই শুরু করুন।',
            'শ্বাস দিতে না পারলে বসে থাকবেন না, শুধু চাপ দিয়ে যান।',
            'দুই চাপের মাঝে বুকে ভর দিয়ে থাকবেন না, বুক পুরো উঠতে দিন।',
            'সাহায্য আসা বা শ্বাস ফেরার আগে থামবেন না। ২ মিনিট পরপর লোক বদলান।',
        ],
        'hospital' => 'শ্বাস ফিরলে কাত করে শুইয়ে পাশে থাকুন। জ্ঞান ফিরলেও হাসপাতালে নিন।',
    ],
    'en' => [
        'title' => 'CPR',
        'line' => 'No answer and no normal breathing: start pushing on the chest now.',
        'words' => 'cardiac arrest heart stopped not breathing no pulse chest compressions mouth to mouth rescue breaths resuscitation',
        'signs' => [
            'No answer when you call or shake the shoulders',
            'The chest does not rise and fall',
            'Only a gasp now and then, which is not normal breathing',
        ],
        'do' => [
            'Shake the shoulders and call loudly. Look for breathing for up to 10 seconds.',
            'Ask someone to call 999. If alone, call yourself and leave it on speaker.',
            'Lay the person flat on a hard floor. Heel of one hand mid chest, other hand on top.',
            'Push at least 2 inches (5 to 6 cm) deep, 100 to 120 times a minute.',
            'If trained, after 30 pushes tilt the head back, pinch the nose and give 2 breaths.',
            'Child over 1: push 2 inches with one or two hands. Breaths are very important.',
            'Baby under 1: push 1.5 inches with two thumbs. Give breaths over nose and mouth.',
        ],
        'dont' => [
            'Do not lose time looking for a pulse. No answer and no normal breathing is enough.',
            'If you cannot give breaths, do not hold back. Just keep pushing.',
            'Do not lean on the chest between pushes. Let it rise fully.',
            'Do not stop before help or breathing comes. Change over every 2 minutes.',
        ],
        'hospital' => 'If breathing returns, lay the person on the side and stay. Go to hospital even when awake.',
    ],
    'sources' => [
        'American Heart Association 2025: adults' => 'https://cpr.heart.org/en/resuscitation-science/cpr-and-ecc-guidelines/adult-basic-life-support',
        'American Heart Association 2025: children' => 'https://cpr.heart.org/en/resuscitation-science/cpr-and-ecc-guidelines/pediatric-basic-life-support',
        'European Resuscitation Council 2025' => 'https://www.erc.edu/media/p5ymaeej/gl2025_layperson_book_ipdf-v11-e.pdf',
    ],
];
