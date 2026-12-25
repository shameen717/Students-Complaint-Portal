<?php

return [

    // Dates on the portal are shown in this timezone.
    'timezone' => 'Asia/Karachi',

    // Largest allowed attachment, in kilobytes. Must stay below
    // upload_max_filesize and post_max_size in php/php.ini (8 MB).
    'attachment_max_kb' => 5120,

    'attachment_types' => ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'],

    // When "Other" is selected the student must write what it is.
    'categories' => [
        'Academic Issue',
        'Faculty Conduct',
        'Campus Facility',
        'Administration',
        'Other',
    ],

    'priorities' => ['Normal', 'High', 'Urgent'],

    // The Department drop-down. Add, remove or rename lines to match your institution.
    'departments' => [
        'Computing & Engineering' => [
            'Artificial Intelligence',
            'Civil Engineering',
            'Computer Science',
            'Computer Systems Engineering',
            'Cyber Security',
            'Data Science',
            'Electrical Engineering',
            'Information Technology',
            'Mechanical Engineering',
            'Software Engineering',
        ],
        'Sciences' => [
            'Biochemistry',
            'Biotechnology',
            'Botany',
            'Chemistry',
            'Environmental Sciences',
            'Geography',
            'Mathematics',
            'Physics',
            'Statistics',
            'Zoology',
        ],
        'Management & Commerce' => [
            'Accounting & Finance',
            'Business Administration',
            'Commerce',
            'Economics',
            'Public Administration',
        ],
        'Arts & Social Sciences' => [
            'Arabic',
            'Education',
            'English',
            'Fine Arts',
            'History',
            'International Relations',
            'Islamic Studies',
            'Law',
            'Library & Information Science',
            'Mass Communication / Media Studies',
            'Pakistan Studies',
            'Physical Education',
            'Political Science',
            'Psychology',
            'Social Work',
            'Sociology',
            'Urdu',
        ],
        'Health & Agriculture' => [
            'Agriculture',
            'Food Science & Technology',
            'Medical Laboratory Technology',
            'Nursing',
            'Nutrition & Dietetics',
            'Pharmacy',
            'Physical Therapy',
            'Veterinary Sciences',
        ],
        'Other' => [
            'Other / Not Listed',
        ],
    ],

];
