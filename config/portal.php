<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Departments
    |--------------------------------------------------------------------------
    | Used on the registration form, the complaint form, the admin filters and
    | the reports. Edit these lists to match the university's real departments.
    */

    'academic_departments' => [
        'Information Technology',
        'Computer Science',
        'Software Engineering',
        'Business Administration',
        'Mathematics',
        'Physics',
        'Chemistry',
        'English',
    ],

    // Offices that can handle complaints but do not have students of their own.
    'offices' => [
        'Examinations',
        'Accounts and Fees',
        'Hostel',
        'Transport',
        'Library',
        'Maintenance',
        'Student Affairs',
    ],

    'staff_roles' => [
        'admin' => 'Administrator',
        'officer' => 'Complaint Officer',
        'department_head' => 'Department Head',
    ],

];
