@php [$care, $doctor] = [App\Support\CareScore::POINTS, App\Support\DoctorScore::POINTS]; @endphp
<x-public :title="__('Rules and sources')" :description="__('How the care score and the doctor score are counted, who sees what, and where the health rules come from.')">
    <div class="page narrow-ish rules">
        <x-title :text="__('Rules and sources')"><x-slot:sub>{{ __('Nothing here is secret. This is how the app counts and where the health rules come from.') }}</x-slot:sub></x-title>

        <section id="groups">
            <h2>{{ __('Blood pressure groups') }}</h2>
            <p>{{ __('The higher of the two numbers decides. The groups follow the 2025 guideline of the American Heart Association and the American College of Cardiology. The group for low pressure comes from another page of the American Heart Association.') }}</p>
            <div class="scroll"><table>
                <thead><tr><th scope="col">{{ __('Group') }}</th><th scope="col">{{ __('Upper') }}</th><td></td><th scope="col">{{ __('Lower') }}</th></tr></thead>
                <tbody>
                    @foreach ([
                        ['normal', __('below :n', ['n' => num(120)]), __('and'), __('below :n', ['n' => num(80)])],
                        ['raised', num('120 - 129'), __('and'), __('below :n', ['n' => num(80)])],
                        ['high1', num('130 - 139'), __('or'), num('80 - 89')],
                        ['high2', __(':n or more', ['n' => num(140)]), __('or'), __(':n or more', ['n' => num(90)])],
                        ['severe', __('above :n', ['n' => num(180)]), __('or'), __('above :n', ['n' => num(120)])],
                        ['low', __('below :n', ['n' => num(90)]), __('or'), __('below :n', ['n' => num(60)])],
                    ] as [$group, $up, $word, $down])
                        <tr><td><x-tag :is="$group"/></td><td class="num">{{ $up }}</td><td class="soft">{{ $word }}</td><td class="num">{{ $down }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
            <p class="soft small">{{ __('For adults who are not pregnant. Only a doctor can say that someone has high or low blood pressure. One reading is not enough.') }}</p>
        </section>

        <section id="sugar">
            <h2>{{ __('Sugar groups') }}</h2>
            <p>{{ __('In mmol/L, for people with diabetes at home. After a meal and at any other time the target ends at 10, on an empty stomach at 7.') }}</p>
            <div class="scroll"><table>
                <thead><tr><th scope="col">{{ __('Group') }}</th><th scope="col">mmol/L</th></tr></thead>
                <tbody>
                    @foreach ([
                        ['sugar-normal', num('4 - 10')], ['sugar-high', __('above :n', ['n' => num(10)])], ['sugar-very-high', __('above :n', ['n' => num(13.9)])],
                        ['sugar-danger', __('above :n', ['n' => num(16.7)])], ['sugar-low', __('below :n', ['n' => num(4)])], ['sugar-very-low', __('below :n', ['n' => num(3)])],
                    ] as [$group, $limit])
                        <tr><td><x-tag :is="$group"/></td><td class="num">{{ $limit }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
            <p class="soft small">{{ __('The pulse gets a note under 50 or over 120 at rest. These two limits are our own careful choice.') }}</p>
        </section>

        <section id="score">
            <h2>{{ __('Care score') }}</h2>
            <p>{{ __('It looks at the last seven days and shows how well the care works, not how ill someone is.') }}</p>
            <ul class="lines points">
                <li><b class="num">{{ num($care['medicine']) }}</b><span class="text">{{ __('Share of the medicines that were marked as taken') }}</span></li>
                <li><b class="num">{{ num($care['measure']) }}</b><span class="text">{{ __('Pressure measured on 3 different days (one day gives 10)') }}</span></li>
                <li><b class="num">{{ num($care['target']) }}</b><span class="text">{{ __('Share of the readings below the target (an upper number under 90 does not count)') }}</span></li>
            </ul>
            <p class="soft">{{ __('Without medicines the first part is left out, without readings the third, and the rest counts up to 100. Measuring always counts. Doses whose time has not come yet do not count.') }}</p>
        </section>

        <section id="doctor">
            <h2>{{ __('Open score of a doctor') }}</h2>
            <ul class="lines points">
                <li><b class="num">{{ num($doctor['checked']) }}</b><span class="text">{{ __('The certificate was checked by an admin') }}</span></li>
                <li><b class="num">{{ num($doctor['answered']) }}</b><span class="text">{{ __('Share of questions that got an answer') }}</span></li>
                <li><b class="num">{{ num($doctor['fast']) }}</b><span class="text">{{ __('Half of the answers came within 24 hours (10 points within 72 hours)') }}</span></li>
                <li><b class="num bad">-{{ num($doctor['complaint']) }}</b><span class="text">{{ __('For every complaint about the doctor that the admin found right') }}</span></li>
            </ul>
            <p class="soft">{{ __('A question counts when it is answered, or when it has waited for 72 hours. A doctor without questions is shown as new, not with a low number.') }}</p>
        </section>

        <section id="ring">
            <h2>{{ __('The ring of the day') }}</h2>
            <div class="ring-row">
                @foreach ([[['done', 'done', 'done', 'done'], true, __('All taken, pressure measured')], [['done', 'done', 'wait', 'wait'], false, __('Two taken, two still to come')], [['done', 'missed', 'done', 'done'], false, __('One was missed')], [['done', 'none', 'none', 'done'], true, __('Nothing to take at noon and in the evening')]] as [$parts, $bp, $text])
                    <figure><x-ring :parts="$parts" :bp="$bp"/><figcaption>{{ $text }}</figcaption></figure>
                @endforeach
            </div>
            <p>{{ __('Each quarter of the ring is a time of day, clockwise from the top: morning, noon, evening, night. The heart gets its colour when the pressure was measured.') }}</p>
        </section>

        <section id="privacy">
            <h2>{{ __('Who can do what') }}</h2>
            <div class="scroll"><table>
                <thead><tr><td></td>@foreach ([__('Reads'), __('Writes'), __('Decides who sees it')] as $what)<th scope="col">{{ $what }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ([
                        [__('The person'), true, true, true],
                        [__('Helper who may manage'), true, true, false],
                        [__('Helper who may only see'), true, false, false],
                        [__('Doctor, while the question is open'), true, false, false],
                        [__('Admin'), false, false, false],
                    ] as $row)
                        <tr><th scope="row">{{ $row[0] }}</th>@foreach (array_slice($row, 1) as $yes)<td>{{ $yes ? __('Yes') : __('No') }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table></div>
            <h2>{{ __('Privacy') }}</h2>
            <ul class="dots">
                <li>{{ __('A profile is seen by its owner and by the people the owner chose. Every change is written in the history of the profile.') }}</li>
                <li>{{ __('A doctor reads a report only while the question is open, at most 30 days.') }}</li>
                <li>{{ __('An admin sees the name of an account, a part of its email, the day of the last visit and the number of profiles. Certificates and complaints about doctors too, but no health records.') }}</li>
                <li>{{ __('The emergency card is off until the owner turns it on. A new code stops the old one.') }}</li>
                <li>{{ __('Whoever continues with Google gives us the name and the email address, nothing else. Google sees no health records. Codes and links leave through the mail service Resend, which sees only the address and that mail.') }}</li>
                <li>{{ __('No advertising, no tracking and no code from other companies on any page.') }}</li>
                <li>{{ __('Whoever deletes an account deletes its records at once. The nightly copies of the database keep them for 14 more days. Practice rooms are deleted after a day.') }}</li>
            </ul>
        </section>

        <section id="sources">
            <h2>{{ __('Where the rules come from') }}</h2>
            <ul class="dots">
                <li><a href="https://www.heart.org/en/health-topics/high-blood-pressure/understanding-blood-pressure-readings" rel="noopener noreferrer" target="_blank">American Heart Association: Understanding Blood Pressure Readings</a></li>
                <li><a href="https://www.heart.org/en/health-topics/high-blood-pressure/understanding-blood-pressure-readings/when-to-call-911-for-high-blood-pressure" rel="noopener noreferrer" target="_blank">American Heart Association: When To Call 911 About High Blood Pressure</a></li>
                <li><a href="https://www.heart.org/en/health-topics/high-blood-pressure/understanding-blood-pressure-readings/monitoring-your-blood-pressure-at-home" rel="noopener noreferrer" target="_blank">American Heart Association: Monitoring Your Blood Pressure at Home</a></li>
                <li><a href="https://www.heart.org/en/health-topics/high-blood-pressure/the-facts-about-high-blood-pressure/low-blood-pressure-when-blood-pressure-is-too-low" rel="noopener noreferrer" target="_blank">American Heart Association: Low Blood Pressure</a></li>
                <li><a href="https://www.heart.org/en/health-topics/high-blood-pressure/the-facts-about-high-blood-pressure/all-about-heart-rate-pulse" rel="noopener noreferrer" target="_blank">American Heart Association: All About Heart Rate</a></li>
                <li><a href="https://www.cdc.gov/high-blood-pressure/about/high-blood-pressure-during-pregnancy.html" rel="noopener noreferrer" target="_blank">CDC: High Blood Pressure During Pregnancy</a></li>
                <li><a href="https://www.stroke.org/en/about-stroke/stroke-symptoms" rel="noopener noreferrer" target="_blank">American Stroke Association: Stroke Symptoms</a></li>
                <li><a href="https://diabetes.org/living-with-diabetes/hypoglycemia-low-blood-glucose/symptoms-treatment" rel="noopener noreferrer" target="_blank">American Diabetes Association: Low blood sugar</a></li>
                <li><a href="https://media.idf.org/media/uploads/2026/04/The-15-15-rule-for-treating-low-blood-glucose-EN.pdf" rel="noopener noreferrer" target="_blank">International Diabetes Federation 2026: The 15-15 rule</a></li>
                <li><a href="https://www.cdc.gov/diabetes/about/diabetic-ketoacidosis.html" rel="noopener noreferrer" target="_blank">CDC: Diabetic Ketoacidosis (very high sugar)</a></li>
                <li><a href="https://www.nhs.uk/conditions/high-blood-sugar-hyperglycaemia/" rel="noopener noreferrer" target="_blank">NHS: High blood sugar</a></li>
                <li>{{ __('Directorate General of Health Services, Bangladesh: national guidelines on hypertension and on diabetes mellitus, 2023.') }}</li>
                <li>{{ __('Every first aid topic names its own sources at the end of its page.') }}</li>
                <li><a href="https://verify.bmdc.org.bd/" rel="noopener noreferrer" target="_blank">Bangladesh Medical and Dental Council: find a registered doctor</a></li>
                <li>{{ __('Emergency numbers: 999 (national emergency service) and 16263 (Shastho Batayon, checked in December 2026).') }}</li>
                <li><a href="https://bangladesh.gov.bd/pages/static-pages/69a55ba386514399668e4e89" rel="noopener noreferrer" target="_blank">999: Bangladesh National Portal</a></li>
                <li><a href="https://bdnews24.com/health/imgu0p6zxc" rel="noopener noreferrer" target="_blank">16263: bdnews24.com, 11 December 2026</a></li>
            </ul>
        </section>
    </div>
</x-public>
