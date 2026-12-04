<?php

/*
 * Single source of truth for public-site content shown on MORE THAN ONE page
 * (landing, athletics, MMSC life, admission process, contact, footer).
 * Edit here (or via .env) and every page follows. Additive: does NOT replace
 * config/mmsc.php (academic_year etc.).
 */

$email = env('MMSC_CONTACT_EMAIL', 'mmsc@gmail.com');
$phone = env('MMSC_CONTACT_PHONE', '0946 226 9257');
$address = ['NHA Compound, Brgy. Poblacion 4117', 'General Mariano Alvarez, Cavite, Philippines'];

return [

    'contact' => [
        'email' => $email,
        'inbox' => env('MMSC_INBOX_EMAIL', $email),
        'phone' => $phone,
        'phone_href' => 'tel:'.env('MMSC_CONTACT_PHONE_E164', '+639462269257'),
        'address' => $address,
        'map_query' => env('MMSC_MAP_QUERY', 'My Messiah School of Cavite, General Mariano Alvarez, Cavite'),
        'hours' => env('MMSC_OFFICE_HOURS'),
        // Facebook page taken from the school's own flyer (fb.com/mymessiahschoolofcavite).
        // Override with MMSC_FACEBOOK_URL in .env. Leave empty to hide the buttons.
        'social' => [
            'facebook' => env('MMSC_FACEBOOK_URL', 'https://www.facebook.com/mymessiahschoolofcavite'),
            'instagram' => env('MMSC_INSTAGRAM_URL'),
            'youtube' => env('MMSC_YOUTUBE_URL'),
        ],
    ],

    /*
     * 'highlights' are derived from each level's description — edit them to
     * match your real curriculum. 'image' values are placeholders (existing files).
     */
    'programs' => [
        ['title' => 'Preschool', 'ages' => 'Nursery – Kindergarten', 'image' => 'hero-photo.jpg',
            'desc' => 'Play-based learning that builds curiosity, language, and social skills.',
            'highlights' => ['Play-based learning', 'Language and early literacy', 'Social and emotional growth']],
        ['title' => 'Elementary', 'ages' => 'Grades 1 – 6', 'image' => 'img6-ms0h608q-ummb.jpg',
            'desc' => 'A strong academic core paired with values formation, grades 1–6.',
            'highlights' => ['Strong academic core', 'Values formation', 'Campus journalism and school events']],
        ['title' => 'Junior High School', 'ages' => 'Grades 7 – 10', 'image' => 'img8-ms0j5mv7-iyk9.jpg',
            'desc' => 'Deepening subject mastery and leadership through grades 7–10.',
            'highlights' => ['Deeper subject mastery', 'Student leadership', 'ESC Grant available']],
        ['title' => 'Senior High School', 'ages' => 'Grades 11 – 12', 'image' => 'hero-photo.jpg',
            'desc' => 'Track specialization preparing students for college and career.',
            'highlights' => ['Academic: ASSH, STEM, BE', 'Technical Professional: HE, ICT', 'SHS Voucher Program']],
    ],

    // Senior High clusters and strands — from the school's "We Offer" flyer.
    'shs_clusters' => [
        ['title' => 'Academic', 'sub' => 'Cluster of Electives', 'strands' => [
            ['code' => 'ASSH', 'name' => 'Arts, Social Sciences, & Humanities'],
            ['code' => 'STEM', 'name' => 'Science, Technology, Engineering, & Mathematics'],
            ['code' => 'BE',   'name' => 'Business & Entrepreneurship'],
        ]],
        ['title' => 'Technical Professional', 'sub' => 'Cluster of Electives', 'strands' => [
            ['code' => 'HE',  'name' => 'Hospitality & Tourism'],
            ['code' => 'ICT', 'name' => 'ICT Support & Computer Programming Technologies'],
        ]],
    ],

    'admission_steps' => [
        ['n' => '01', 'title' => 'Click "Apply Now"', 'desc' => 'Click Apply Now on the homepage banner or menu to start your online registration, then sign in with your Google/Gmail account.'],
        ['n' => '02', 'title' => 'Fill Out Form & Upload Requirements', 'desc' => 'Complete the form with accurate details, then upload scanned PSA Birth Certificate, Report Card/Form 138, and 2x2 photo.'],
        ['n' => '03', 'title' => 'Review & Submit', 'desc' => 'Double-check your details and files, accept the data privacy agreement, and submit your application.'],
        ['n' => '04', 'title' => 'Download E-Application Form', 'desc' => 'Download your generated form with your unique Application Reference Code.'],
        ['n' => '05', 'title' => 'On-site Document Submission', 'desc' => "Visit the MMSC Registrar's Office with original documents and your printed E-Application Form for verification."],
        ['n' => '06', 'title' => 'Pay & Complete Enrollment', 'desc' => 'Choose your payment scheme, pay the reservation/down payment, and receive your official Student ID.'],
    ],

    'requirements' => [
        'A Google/Gmail account to sign in and register online',
        'Scanned PSA Birth Certificate',
        'Report Card / Form 138',
        'One 2x2 photo',
        'Original documents and your printed E-Application Form (with Application Reference Code) for on-site verification',
    ],

    'faqs' => [
        ['q' => 'What documents are required?', 'a' => 'A completed application form, PSA birth certificate, report card or school records (if transferring), and 2x2 photos. Our admissions office will confirm the full checklist once you submit your inquiry.'],
        ['q' => 'Is there an entrance exam or interview?', 'a' => 'Yes, applicants take a short grade-appropriate assessment and join a family interview as part of the admissions process.'],
        ['q' => "How will I know if I've been accepted?", 'a' => 'Admission results are released through your applicant portal and by email, followed by a confirmation period to secure your slot.'],
        ['q' => 'Who can I contact for help?', 'a' => "Reach our admissions office at {$email} or {$phone}, or visit us at ".implode(', ', $address).'.'],
    ],

    // MMSC Life — shown on the landing page and the MMSC Life page.
    'campus_experience' => [
        ['title' => 'Dining On Campus', 'image' => 'img6-ms0h608q-ummb.jpg', 'desc' => 'A guided look at our dining hall and everyday student favorites, from morning snacks to shared lunches with friends.'],
        ['title' => 'Arts & Culture', 'image' => 'hero-photo.jpg', 'desc' => 'See where students rehearse, perform, and celebrate Filipino heritage through music, dance, and the visual arts.'],
        ['title' => 'Health & Wellness', 'image' => 'img8-ms0j5mv7-iyk9.jpg', 'desc' => 'A walk through our clinic and wellness programs that keep students healthy, supported, and ready to learn.'],
    ],

    /*
     * Athletics — from "MMSC - EVENTS.docx". 'slug' is the anchor on the
     * Athletics page. 'image' values are placeholders: swap in real team photos.
     */
    'athletics' => [
        ['slug' => 'basketball', 'tag' => 'Team Sport', 'title' => 'Basketball', 'image' => 'img8-ms0j5mv7-iyk9.jpg',
            'blurb' => 'From the Municipal Meet to the ECSU Meet.',
            'detail' => 'Our basketball athletes took the court from the Municipal Meet all the way to the ECSU Meet, representing MMSC with heart.'],
        ['slug' => 'volleyball', 'tag' => 'Team Sport', 'title' => 'Volleyball', 'image' => 'img6-ms0h608q-ummb.jpg',
            'blurb' => 'From the Municipal Meet to the ECSU Meet.',
            'detail' => 'Our volleyball athletes competed from the Municipal Meet through the ECSU Meet, building teamwork and discipline along the way.'],
        ['slug' => 'football', 'tag' => 'Tournament', 'title' => 'Football', 'image' => 'hero-photo.jpg',
            'blurb' => 'Biñan City Football Tournament.',
            'detail' => 'A remarkable achievement built on teamwork, discipline, determination, and passion for the game — played with pride and integrity.'],
        ['slug' => 'sportsfest', 'tag' => 'School Event', 'title' => 'Sportsfest Day 2026', 'image' => 'img8-ms0j5mv7-iyk9.jpg',
            'blurb' => 'One project down, more to come!',
            'detail' => 'The Artisan Family thanks everyone who gave their time, effort, ideas, and support. It may be their first project, but it is a memory they will carry with them.'],
    ],

    /*
     * Campus stories — from the docx. No exact dates in the source, so only a
     * tag and year are shown. 'group' decides which page lists it:
     * 'athletics' or 'life'. The landing "Events" row shows the first 3.
     */
    'stories' => [
        ['group' => 'life', 'tag' => 'Campus Press', 'year' => '2026', 'title' => 'Campus Journalism 2026',
            'summary' => 'From the Elementary and Junior High School to the Senior High School department, our young journalists continue to write, capture, and tell stories that matter.',
            'image' => 'img6-ms0h608q-ummb.jpg'],
        ['group' => 'athletics', 'tag' => 'Athletics', 'year' => null, 'title' => 'Basketball and Volleyball Athletes',
            'summary' => 'From the Municipal Meet to the ECSU Meet, our basketball and volleyball athletes took the court and represented MMSC.',
            'image' => 'img8-ms0j5mv7-iyk9.jpg'],
        ['group' => 'life', 'tag' => 'Student Leadership', 'year' => '2026', 'title' => 'Lead with Purpose: Direction, Connection, and Action',
            'summary' => 'The Supreme Pupil Council from the Main and Delas Alas Campus, together with their advisers, took part in the Young Leaders’ Convention 2026 at Magdiwang Hall, GMA Municipal.',
            'image' => 'hero-photo.jpg'],
        ['group' => 'athletics', 'tag' => 'Sportsfest', 'year' => '2026', 'title' => 'Sportsfest Day 2026: One Project Down, More to Come!',
            'summary' => 'As the Artisan Family, we are truly grateful to everyone who gave their time, effort, ideas, and support. It may be our first project, but it is a memory we will carry with us.',
            'image' => 'img8-ms0j5mv7-iyk9.jpg'],
        ['group' => 'life', 'tag' => 'Student Life', 'year' => '2026', 'title' => 'Cook-Out and Traveloza Day 2026',
            'summary' => 'A day filled with delicious creations, exciting activities, creativity, teamwork, and unforgettable moments.',
            'image' => 'img6-ms0h608q-ummb.jpg'],
        ['group' => 'life', 'tag' => 'Student Life', 'year' => '2026', 'title' => 'BizFest 2026',
            'summary' => 'Exciting challenges, engaging activities, teamwork, creativity, and friendly competition made BizFest 2026 one to remember.',
            'image' => 'hero-photo.jpg'],
        ['group' => 'athletics', 'tag' => 'Athletics', 'year' => null, 'title' => 'Biñan City Football Tournament',
            'summary' => 'A remarkable achievement built on teamwork, discipline, determination, and passion for the game. Our players fought hard, played with heart, and represented MMSC with pride and integrity.',
            'image' => 'img8-ms0j5mv7-iyk9.jpg'],
    ],
];
