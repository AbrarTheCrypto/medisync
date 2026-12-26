<?php

// What the invented doctor says to a reading (app/Support/SampleDoctors.php), one text for every group in steps.php.
// It says the same as the steps there, only shorter. The second text is for a second measurement within an hour.

return [

    // Blood pressure

    'low' => [
        'bn' => [
            'প্রেশার কমের দিকে। মাথা ঘুরলে বা দুর্বল লাগলে শুয়ে পড়ুন, পায়ের নিচে বালিশ দিন। হার্ট বা কিডনির রোগ না থাকলে এক গ্লাস পানি ধীরে ধীরে খান, ১৫ মিনিট পর আবার মাপুন। প্রেশারের ওষুধ নিজে বন্ধ করবেন না, পরের ডোজের আগে ডাক্তারকে ফোন করুন।',
            'দ্বিতীয়বারও কম। শরীর ভালো লাগলে চিন্তা নেই, লক্ষণ ছাড়া কম প্রেশার সাধারণত ক্ষতি করে না। মাথা ঘুরলে বা বারবার কম এলে সব ওষুধ সাথে নিয়ে ডাক্তার দেখান।',
        ],
        'en' => [
            'The pressure is on the low side. Dizzy or weak? Lie down with a pillow under the legs. Without heart or kidney disease slowly drink a glass of water, and measure again after 15 minutes. Do not stop pressure medicine on your own, call your doctor before the next dose.',
            'Low again. If you feel well, do not worry: low pressure without signs usually does no harm. If you feel dizzy or it is often low, see a doctor and bring all your medicines.',
        ],
    ],

    'normal' => [
        'bn' => ['প্রেশার স্বাভাবিক, ভালো চলছে। ওষুধ থাকলে আগের নিয়মেই খান, সংখ্যা ভালো দেখে বন্ধ করবেন না। সারা দিনে এক চা চামচের কম লবণ আর সপ্তাহে ৫ দিন ৩০ মিনিট হাঁটা, এটুকু ধরে রাখুন।'],
        'en' => ['The pressure is normal, well done. Go on with the medicine as before and do not stop it because the number is good. Less than one teaspoon of salt a day and a walk of 30 minutes on 5 days of the week, keep that up.'],
    ],

    'raised' => [
        'bn' => ['এটা এখনো হাই প্রেশার নয়, তবে একটু বেশি। চা, সিগারেট বা ব্যায়ামের পরে মেপে থাকলে ৩০ মিনিট পর আবার মাপুন। পাতে আলগা লবণ নেবেন না। এক সপ্তাহ রোজ সকালে ও সন্ধ্যায় মাপুন, এমনই থাকলে ডাক্তারকে দেখান।'],
        'en' => ['This is not high pressure yet, but a little above normal. Measured after tea, a cigarette or exercise? Then measure again after 30 minutes. Put no extra salt on your plate. Measure every morning and evening for a week and show a doctor if it stays like this.'],
    ],

    'high1' => [
        'bn' => [
            'প্রেশার কিছুটা বেশি। চেয়ারে হেলান দিয়ে চুপচাপ বসুন, ১৫ মিনিট পর আবার মাপুন। রোজকার ওষুধ ঠিক সময়ে খান, আজ আলগা লবণ, আচার আর চিপস বাদ দিন। নিজে থেকে বাড়তি ট্যাবলেট খাবেন না।',
            'দ্বিতীয়বারও কিছুটা বেশি। ৭ দিন রোজ সকালে ও সন্ধ্যায় মাপুন, তারপর ডাক্তারকে সংখ্যাগুলো দেখান।',
        ],
        'en' => [
            'The pressure is somewhat high. Sit quietly, lean back, and measure again after 15 minutes. Take the daily medicine on time and leave out extra salt, pickles and chips today. Take no extra tablet on your own.',
            'Somewhat high again. Measure every morning and evening for 7 days, then show the numbers to a doctor.',
        ],
    ],

    'high2' => [
        'bn' => [
            'প্রেশার বেশি, হালকাভাবে নেবেন না। চুপচাপ বসে থাকুন, ১৫ মিনিট পর আবার মাপুন। গর্ভবতী হলে আজই হাসপাতালে যান। নিজে থেকে বাড়তি ট্যাবলেট খাবেন না, প্রেশার হঠাৎ কমলে স্ট্রোক হতে পারে।',
            'দ্বিতীয়বারও বেশি। ওপরেরটা ১৭০ বা নিচেরটা ১১০ ছুঁলে বা ছাড়ালে আজই ডাক্তার দেখান। এর নিচে হলে ৭ দিন রোজ সকালে ও সন্ধ্যায় মাপুন, আর এই সপ্তাহেই ডাক্তার দেখান।',
        ],
        'en' => [
            'The pressure is high, take it seriously. Sit quietly and measure again after 15 minutes. If you are pregnant, go to a hospital today. Take no extra tablet on your own, a sudden drop can cause a stroke.',
            'High again. If the upper number is 170 or more, or the lower one 110 or more, see a doctor today. Below that, measure every morning and evening for 7 days and see a doctor this week.',
        ],
    ],

    'severe' => [
        'bn' => [
            'এই প্রেশার বিপজ্জনক। বুকে ব্যথা, শ্বাসকষ্ট, হাত-পা অবশ বা হঠাৎ চোখে কম দেখা, একটা থাকলেও এখনই ৯৯৯ এ কল করুন। গর্ভবতী হলে এখনই হাসপাতালে যান। এসব না হলে চুপচাপ বসুন, ৫ মিনিট পর আবার মাপুন। জিভের নিচে কোনো ট্যাবলেট দেবেন না।',
            'দ্বিতীয়বারও বিপজ্জনক রকম বেশি। আজই ডাক্তারের কাছে বা হাসপাতালে যান, নিজে গাড়ি চালাবেন না। বিপদের একটা লক্ষণ থাকলেও ৯৯৯ এ কল করুন।',
        ],
        'en' => [
            'This pressure is dangerous. Chest pain, trouble breathing, a numb arm or leg, sudden trouble seeing: with any one of them call 999 now. If you are pregnant, go to a hospital now. Otherwise sit quietly and measure again after 5 minutes. Put no tablet under the tongue.',
            'Dangerously high again. Go to a doctor or a hospital today and do not drive yourself. With any sign of danger call 999.',
        ],
    ],

    // Blood sugar

    'sugar-very-low' => [
        'bn' => ['সুগার বিপজ্জনক রকম কম। জেগে আছে আর গিলতে পারে? এখনই ৪ চা চামচ চিনি আধা গ্লাস পানিতে গুলে খাওয়ান। জ্ঞান না থাকলে মুখে কিছু দেবেন না, ৯৯৯ এ কল করুন। ১৫ মিনিট পর আবার মাপুন। চকলেট দেরিতে কাজ করে, তাই আগে চিনি, পরে চকলেট।'],
        'en' => ['The sugar is dangerously low. Awake and able to swallow? Give 4 teaspoons of sugar in half a glass of water now. Not awake? Put nothing into the mouth and call 999. Measure again after 15 minutes. Chocolate works late, so sugar first and chocolate after that.'],
    ],

    'sugar-low' => [
        'bn' => ['সুগার কমে গেছে। ৪ চা চামচ চিনি বা গ্লুকোজ আধা গ্লাস পানিতে গুলে এখনই খান, রোজা থাকলে ভেঙে ফেলুন। ১৫ মিনিট পর আবার মাপুন। ৪ এর ওপরে উঠলে ভাত, রুটি বা বিস্কুট খান, আর কেন কমল ডাক্তারকে জানান।'],
        'en' => ['The sugar is low. Drink 4 teaspoons of sugar or glucose in half a glass of water now, and break the fast if you are fasting. Measure again after 15 minutes. When it is above 4, eat rice, bread or biscuits, and tell your doctor why it dropped.'],
    ],

    'sugar-normal' => [
        'bn' => ['সুগার টার্গেটের মধ্যে আছে, ভালো চলছে। ওষুধ বা ইনসুলিন আগের নিয়মেই নিন, কোনো বেলার খাবার বাদ দেবেন না। প্লেটের অর্ধেক সবজি রাখুন আর সপ্তাহে ৫ দিন ৩০ মিনিট হাঁটুন।'],
        'en' => ['The sugar is in the target, well done. Go on with the medicine or insulin as before and skip no meal. Fill half of the plate with vegetables and walk 30 minutes on 5 days of the week.'],
    ],

    'sugar-high' => [
        'bn' => ['সুগার বেশি। হাত ধুয়ে মুছে আরেকবার মাপুন, আঙুলে মিষ্টি লেগে থাকলে ভুল আসে। এক গ্লাস পানি খান, আজকের ওষুধ বা ইনসুলিন বাদ পড়েছে কি না দেখুন। ৪ ঘণ্টা পর আবার মাপুন, রাতে হলে সকালে খালি পেটে। নিজে থেকে বাড়তি ইনসুলিন নেবেন না।'],
        'en' => ['The sugar is high. Wash and dry your hands and measure once more, something sweet on the finger gives a wrong number. Drink a glass of water and check whether the medicine or insulin of today was missed. Measure again after 4 hours, at night in the morning before breakfast. Take no extra insulin on your own.'],
    ],

    'sugar-very-high' => [
        'bn' => ['সুগার খুব বেশি, আজই ডাক্তারকে ফোন করুন। না পেলে ১৬২৬৩ এ কল করুন। হার্ট বা কিডনির রোগ না থাকলে প্রতি ঘণ্টায় এক গ্লাস পানি খান, আজ বিশ্রাম নিন। ২ ঘণ্টা পর আবার মাপুন। ৬ ঘণ্টা ধরে ১৪ এর বেশি থাকলে হাসপাতালে যান।'],
        'en' => ['The sugar is very high, call your doctor today. Nobody answers? Call 16263. Without heart or kidney disease drink a glass of water every hour, and rest today. Measure again after 2 hours. If it stays above 14 for 6 hours, go to a hospital.'],
    ],

    'sugar-danger' => [
        'bn' => ['সুগার বিপজ্জনক রকম বেশি। বারবার বমি, পেটে খুব ব্যথা, ঘন ঘন জোরে শ্বাস বা খুব ঝিমানি, একটা থাকলেও এখনই ৯৯৯ এ কল করুন। গর্ভবতী, শিশু বা টাইপ ১ ডায়াবেটিস হলে এখনই হাসপাতালে যান। এসব না হলে এখনই ডাক্তারকে ফোন করুন আর ২ ঘণ্টা পর আবার মাপুন।'],
        'en' => ['The sugar is dangerously high. Vomiting again and again, strong belly pain, fast deep breathing or very drowsy: with any one of them call 999 now. Pregnant, a child or type 1 diabetes: go to a hospital now. Otherwise call your doctor now and measure again after 2 hours.'],
    ],
];
