<?php

/*
| What a form says when something is missing or wrong, in everyday words.
| Only the rules that the controllers use are here. First the general texts, then ("custom")
| better ones for a single field, then the names of the fields.
*/

$morning = 'Choose a morning time between 4:00 AM and 11:59 AM.';
$noon = 'Choose a noon time between 12:00 PM and 3:59 PM.';
$evening = 'Choose an evening time between 4:00 PM and 7:59 PM.';
$night = 'Choose a night time between 8:00 PM and 11:59 PM.';
$photo = 'Choose a JPG or PNG picture.';
$month = 'Choose a day within the next 30 days.';
$year = 'Write the year of birth with four digits, like 1966.';

return [
    'accepted' => 'Tick this box.',
    'after' => 'The :attribute has to be later.',
    'after_or_equal' => 'The :attribute has to be later.',
    'array' => 'Choose from the list.',
    'before' => 'The :attribute has to be earlier.',
    'before_or_equal' => 'The :attribute has to be earlier.',
    'between' => ['numeric' => 'The :attribute has to be between :min and :max.'],
    'boolean' => 'Choose yes or no.',
    'current_password' => 'This is not the right password. Try again.',
    'date' => 'Check the :attribute.',
    'date_format' => 'Check the :attribute.',
    'dimensions' => 'This picture is too large. Choose a smaller one.',
    'email' => 'This does not look like an email address. Check it again.',
    'gt' => ['numeric' => 'The :attribute has to be higher.'],
    'image' => $photo,
    'in' => 'Choose one from the list.',
    'integer' => 'Write the :attribute as a whole number.',
    'max' => [
        'file' => 'This file is too large. Choose a smaller one.',
        'string' => 'The :attribute is too long. At most :max letters fit.',
    ],
    'mimes' => $photo,
    'min' => ['string' => 'The :attribute is too short. Write at least :min letters.'],
    'numeric' => 'Write the :attribute as a number.',
    'password' => [
        'letters' => 'The password needs at least one letter.',
        'numbers' => 'The password needs at least one number.',
    ],
    'regex' => 'Check the :attribute.',
    'required' => 'The :attribute is missing.',
    'required_if' => 'The :attribute is missing.',
    'required_unless' => 'The :attribute is missing.',
    'string' => 'Check the :attribute.',
    'unique' => 'This :attribute is already in use.',
    'uploaded' => 'The file did not arrive. Try again, or choose a smaller file.',

    'custom' => [
        'systolic' => [
            'between' => 'The upper number does not look right. Look at the meter and write it again.',
            'gt' => 'The upper number has to be higher than the lower one. Did they change places?',
        ],
        'diastolic' => ['between' => 'The lower number does not look right. Look at the meter and write it again.'],
        'pulse' => ['between' => 'The pulse does not look right. Look at the meter and write it again.'],
        'value' => [
            'numeric' => 'Write digits only, like 6.4.',
            'between' => 'This number has to be between :min and :max. Look at the meter and write it again.',
        ],
        'note' => ['required' => 'Write in a few words what is wrong.'],
        'taken_at' => [
            'before_or_equal' => 'This time has not come yet. Choose the time when you measured.',
            'after' => 'Check the date.',
        ],
        'target_systolic' => ['gt' => 'The upper target has to be higher than the lower one.'],

        'email' => ['unique' => 'There is already an account with this email. Log in instead.'],
        'password' => ['min' => 'The password needs :min or more letters and numbers.'],
        'role' => ['required' => 'Choose family or doctor.'],
        'relation' => ['required' => 'Choose who it is in the family.'],
        'birth_year' => ['integer' => $year, 'between' => $year],
        'needed_on' => ['after_or_equal' => $month, 'before_or_equal' => $month],
        'last_given_on' => ['before_or_equal' => 'Choose today or an earlier day.'],
        'phone' => ['regex' => 'Write the phone number with digits only, like 01XXXXXXXXX.'],

        'every' => ['required' => 'Choose how often.'],
        'first' => [
            'required' => 'Choose the day of the next tablet.',
            'after_or_equal' => 'Choose today or a later date.',
            'before' => 'Choose a date within the next three months.',
        ],
        'morning_time' => ['after_or_equal' => $morning, 'before' => $morning],
        'noon_time' => ['after_or_equal' => $noon, 'before' => $noon],
        'evening_time' => ['after_or_equal' => $evening, 'before' => $evening],
        'night_time' => ['after_or_equal' => $night, 'before_or_equal' => $night],

        'question' => ['required' => 'Write your question.', 'min' => 'Write a little more, so that the doctor understands the question.'],
        'agree' => ['accepted' => 'Tick this box. Without the report the doctor cannot answer.'],
        'reason' => ['required' => 'Write what happened.', 'min' => 'Write a little more about what happened.'],
        'advice' => ['required' => 'Write your answer.', 'min' => 'Write a little more, so that the family understands the answer.'],
        'next_visit' => ['after' => 'Choose a date after today.', 'before' => 'Choose a date within the next two years.'],
        'bmdc_no' => ['regex' => 'The BMDC number can have English letters, digits and a dash (-).'],
        'certificate' => ['max' => 'This picture is larger than 4 MB. Choose a smaller one.'],
        'admin_note' => ['required_unless' => 'Write the reason. The doctor reads it.'],
        'level' => ['required_if' => 'Choose what this person may do.'],
    ],

    'attributes' => [
        'name' => 'name',
        'name_again' => 'name',
        'email' => 'email',
        'password' => 'password',
        'current_password' => 'current password',
        'confirm_password' => 'password',
        'role' => 'kind of account',

        'relation' => 'place in the family',
        'birth_year' => 'year of birth',
        'sex' => 'sex',
        'blood_group' => 'blood group',
        'conditions' => 'list of health problems',
        'allergies' => 'list of allergies',
        'target_systolic' => 'upper target',
        'target_diastolic' => 'lower target',

        'systolic' => 'upper number',
        'diastolic' => 'lower number',
        'pulse' => 'pulse',
        'value' => 'number',
        'context' => 'time or arm',
        'note' => 'note',
        'taken_at' => 'time',

        'morning' => 'morning dose',
        'noon' => 'noon dose',
        'evening' => 'evening dose',
        'night' => 'night dose',
        'dose' => 'dose',
        'every' => 'number of days between two doses',
        'first' => 'day of the next tablet',
        'food' => 'answer about food',
        'shape' => 'shape',
        'colour' => 'colour',
        'stock' => 'number of tablets at home',
        'add' => 'number of new tablets',
        'days' => 'number of days',
        'morning_time' => 'morning time',
        'noon_time' => 'noon time',
        'evening_time' => 'evening time',
        'night_time' => 'night time',

        'question' => 'question',
        'agree' => 'permission',
        'reason' => 'reason',
        'advice' => 'answer',
        'next_visit' => 'date of the next visit',
        'bmdc_no' => 'BMDC number',
        'specialty' => 'kind of doctor',
        'hospital' => 'hospital or chamber',
        'district' => 'district',
        'certificate' => 'photo of the certificate',
        'admin_note' => 'reason',
        'phone' => 'phone number',
        'bags' => 'number of bags',
        'needed_on' => 'day',
        'last_given_on' => 'day',
        'level' => 'permission',
    ],
];
