<?php

/*
| What a form says when something is missing or wrong, in everyday words.
| Only the rules that the controllers use are here. First the general texts, then ("custom")
| better ones for a single field, then the names of the fields.
*/

$morning = 'সকালের সময় ভোর ৪:০০ থেকে সকাল ১১:৫৯ এর মধ্যে দিন।';
$noon = 'দুপুরের সময় দুপুর ১২:০০ থেকে বিকাল ৩:৫৯ এর মধ্যে দিন।';
$evening = 'সন্ধ্যার সময় বিকাল ৪:০০ থেকে সন্ধ্যা ৭:৫৯ এর মধ্যে দিন।';
$night = 'রাতের সময় রাত ৮:০০ থেকে রাত ১১:৫৯ এর মধ্যে দিন।';
$photo = 'JPG বা PNG ছবি দিন।';
$month = 'আজ থেকে ৩০ দিনের মধ্যে একটা তারিখ দিন।';
$year = 'জন্মসাল চার সংখ্যায় লিখুন, যেমন ১৯৬৬।';

return [
    'accepted' => 'এখানে টিক দিন।',
    'after' => ':attribute আরও পরের দিন।',
    'after_or_equal' => ':attribute আরও পরের দিন।',
    'array' => 'তালিকা থেকে বেছে নিন।',
    'before' => ':attribute আরও আগের দিন।',
    'before_or_equal' => ':attribute আরও আগের দিন।',
    'between' => ['numeric' => ':attribute :min থেকে :max এর মধ্যে দিন।'],
    'boolean' => 'হ্যাঁ বা না, একটা বেছে নিন।',
    'current_password' => 'পাসওয়ার্ড মেলেনি। আবার লিখুন।',
    'date' => ':attribute ঠিক করে দিন।',
    'date_format' => ':attribute ঠিক করে দিন।',
    'dimensions' => 'ছবিটা অনেক বড়। ছোট একটা ছবি দিন।',
    'email' => 'ইমেইলটা ঠিক করে লিখুন।',
    'gt' => ['numeric' => ':attribute আরও বড় হবে।'],
    'image' => $photo,
    'in' => 'তালিকা থেকে একটা বেছে নিন।',
    'integer' => ':attribute দশমিক ছাড়া লিখুন, শুধু সংখ্যায়।',
    'max' => [
        'file' => 'ফাইলটা অনেক বড়। ছোট একটা ফাইল দিন।',
        'string' => ':attribute ছোট করে লিখুন, সর্বোচ্চ :max অক্ষর।',
    ],
    'mimes' => $photo,
    'min' => ['string' => ':attribute আরেকটু বড় করে লিখুন, অন্তত :min অক্ষর।'],
    'numeric' => ':attribute শুধু সংখ্যায় লিখুন।',
    'password' => [
        'letters' => 'পাসওয়ার্ডে অন্তত একটা অক্ষর দিন।',
        'numbers' => 'পাসওয়ার্ডে অন্তত একটা সংখ্যা দিন।',
    ],
    'regex' => ':attribute ঠিক করে লিখুন।',
    'required' => ':attribute দিন।',
    'required_if' => ':attribute দিন।',
    'required_unless' => ':attribute দিন।',
    'string' => ':attribute ঠিক করে লিখুন।',
    'unique' => ':attribute আগে থেকেই আছে।',
    'uploaded' => 'ফাইলটা পৌঁছায়নি। আবার চেষ্টা করুন, না হলে ছোট একটা ফাইল দিন।',

    'custom' => [
        'systolic' => [
            'required' => 'ওপরের সংখ্যাটা লিখুন।',
            'between' => 'ওপরের সংখ্যাটা ঠিক মনে হচ্ছে না। মেশিন দেখে আবার লিখুন।',
            'gt' => 'ওপরের সংখ্যা নিচেরটার চেয়ে বড় হবে। দুটো উল্টে গেছে কি না দেখুন।',
        ],
        'diastolic' => [
            'required' => 'নিচের সংখ্যাটা লিখুন।',
            'between' => 'নিচের সংখ্যাটা ঠিক মনে হচ্ছে না। মেশিন দেখে আবার লিখুন।',
        ],
        'pulse' => ['between' => 'পালস ঠিক মনে হচ্ছে না। মেশিন দেখে আবার লিখুন।'],
        'value' => [
            'required' => 'মেশিনের সংখ্যাটা লিখুন।',
            'numeric' => 'শুধু সংখ্যা লিখুন।',
            'between' => 'সংখ্যাটা :min থেকে :max এর মধ্যে হবে। মেশিন দেখে আবার লিখুন।',
        ],
        'note' => ['required' => 'কী সমস্যা, দু-এক কথায় লিখুন।'],
        'taken_at' => [
            'before_or_equal' => 'সামনের সময় দেওয়া যাবে না। যখন মেপেছেন, সেই সময়টা দিন।',
            'after' => 'তারিখটা ঠিক করে দিন।',
        ],
        'target_systolic' => ['gt' => 'ওপরের টার্গেট নিচেরটার চেয়ে বড় হবে।'],

        'email' => ['required' => 'ইমেইল লিখুন।', 'unique' => 'এই ইমেইলে আগে থেকেই অ্যাকাউন্ট আছে। লগইন করুন।'],
        'password' => ['required' => 'পাসওয়ার্ড লিখুন।', 'min' => 'পাসওয়ার্ডে অন্তত :minটি অক্ষর বা সংখ্যা দিন।'],
        'role' => ['required' => 'পরিবার না ডাক্তার, একটা বেছে নিন।'],
        'name' => ['required' => 'নাম লিখুন।'],
        'name_again' => ['required' => 'নামটা লিখুন।'],
        'relation' => ['required' => 'পরিবারে তিনি কে, একটা বেছে নিন।'],
        'birth_year' => ['integer' => $year, 'between' => $year],
        'needed_on' => ['after_or_equal' => $month, 'before_or_equal' => $month],
        'last_given_on' => ['before_or_equal' => 'আজ বা তার আগের একটা তারিখ দিন।'],
        'phone' => ['regex' => 'ফোন নম্বরে শুধু সংখ্যা দিন, যেমন ০১XXXXXXXXX।'],

        'every' => ['required' => 'কত দিন পর পর, একটা বেছে নিন।'],
        'first' => [
            'required' => 'পরের ট্যাবলেট কবে, তারিখটা দিন।',
            'after_or_equal' => 'আজ বা তার পরের একটা তারিখ দিন।',
            'before' => 'তিন মাসের মধ্যে একটা তারিখ দিন।',
        ],
        'stock' => ['numeric' => 'বাসায় কয়টা আছে, শুধু সংখ্যায় লিখুন।', 'between' => 'বাসায় কয়টা আছে, :min থেকে :max এর মধ্যে লিখুন।'],
        'days' => ['integer' => 'কত দিন খাবেন, শুধু সংখ্যায় লিখুন।', 'between' => 'কত দিন খাবেন, :min থেকে :max এর মধ্যে লিখুন।'],
        'morning_time' => ['after_or_equal' => $morning, 'before' => $morning],
        'noon_time' => ['after_or_equal' => $noon, 'before' => $noon],
        'evening_time' => ['after_or_equal' => $evening, 'before' => $evening],
        'night_time' => ['after_or_equal' => $night, 'before_or_equal' => $night],

        'question' => ['required' => 'আপনার প্রশ্নটা লিখুন।', 'min' => 'প্রশ্নটা আরেকটু খুলে লিখুন।'],
        'agree' => ['accepted' => 'টিক দিন, না হলে ডাক্তার রিপোর্ট দেখে উত্তর দিতে পারবেন না।'],
        'reason' => ['required' => 'কী হয়েছে লিখুন।', 'min' => 'কী হয়েছে, আরেকটু খুলে লিখুন।'],
        'advice' => ['required' => 'উত্তরটা লিখুন।', 'min' => 'উত্তরটা আরেকটু খুলে লিখুন।'],
        'next_visit' => ['after' => 'আজকের পরের একটা তারিখ দিন।', 'before' => 'দুই বছরের মধ্যে একটা তারিখ দিন।'],
        'specialty' => ['required' => 'কোন বিষয়ের ডাক্তার, বেছে নিন।'],
        'bmdc_no' => ['regex' => 'বিএমডিসি নম্বরে শুধু ইংরেজি অক্ষর, সংখ্যা আর ড্যাশ (-) দিন।'],
        'certificate' => ['max' => 'ছবিটা ৪ MB এর চেয়ে বড়। ছোট একটা ছবি দিন।'],
        'admin_note' => ['required_unless' => 'কারণটা লিখুন। ডাক্তার এটা পড়বেন।'],
        'level' => ['required_if' => 'কী অনুমতি দেবেন, একটা বেছে নিন।'],
    ],

    'attributes' => [
        'name' => 'নাম',
        'name_again' => 'নাম',
        'email' => 'ইমেইল',
        'password' => 'পাসওয়ার্ড',
        'current_password' => 'এখনকার পাসওয়ার্ড',
        'confirm_password' => 'পাসওয়ার্ড',
        'role' => 'অ্যাকাউন্টের ধরন',

        'relation' => 'সম্পর্ক',
        'birth_year' => 'জন্মসাল',
        'sex' => 'লিঙ্গ',
        'blood_group' => 'রক্তের গ্রুপ',
        'conditions' => 'রোগের নাম',
        'allergies' => 'অ্যালার্জি',
        'target_systolic' => 'ওপরের টার্গেট',
        'target_diastolic' => 'নিচের টার্গেট',

        'systolic' => 'ওপরের সংখ্যা',
        'diastolic' => 'নিচের সংখ্যা',
        'pulse' => 'পালস',
        'value' => 'সংখ্যা',
        'context' => 'কখন বা কোন হাতে',
        'note' => 'নোট',
        'taken_at' => 'সময়',

        'morning' => 'সকালের ডোজ',
        'noon' => 'দুপুরের ডোজ',
        'evening' => 'সন্ধ্যার ডোজ',
        'night' => 'রাতের ডোজ',
        'dose' => 'ডোজ',
        'every' => 'কত দিন পর পর',
        'first' => 'পরের ট্যাবলেটের তারিখ',
        'food' => 'খাবারের সময়',
        'shape' => 'ওষুধের আকার',
        'colour' => 'ওষুধের রং',
        'stock' => 'বাসায় থাকা ট্যাবলেট',
        'add' => 'ট্যাবলেটের সংখ্যা',
        'days' => 'দিনের সংখ্যা',
        'morning_time' => 'সকালের সময়',
        'noon_time' => 'দুপুরের সময়',
        'evening_time' => 'সন্ধ্যার সময়',
        'night_time' => 'রাতের সময়',

        'question' => 'প্রশ্ন',
        'agree' => 'অনুমতি',
        'reason' => 'কারণ',
        'advice' => 'উত্তর',
        'next_visit' => 'আবার দেখানোর তারিখ',
        'bmdc_no' => 'বিএমডিসি নম্বর',
        'specialty' => 'কোন বিষয়ের ডাক্তার',
        'hospital' => 'হাসপাতাল বা চেম্বার',
        'district' => 'জেলা',
        'certificate' => 'সার্টিফিকেটের ছবি',
        'admin_note' => 'কারণ',
        'phone' => 'ফোন নম্বর',
        'bags' => 'কয় ব্যাগ',
        'needed_on' => 'তারিখ',
        'last_given_on' => 'তারিখ',
        'level' => 'অনুমতি',
    ],
];
