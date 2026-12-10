<?php

return [
    'email_notifications' => env('DORMITORY_EMAIL_NOTIFICATIONS_ENABLED', false),
    'diversity_enabled' => env('DORMITORY_DIVERSITY_ENABLED', false),
    'diversity_fields' => [
        'municipality' => 'Municipality or city',
        'province' => 'Province',
        'region' => 'Region',
        'program' => 'Academic program',
        'college' => 'College or department',
        'year_level' => 'Year level',
    ],
    'interests' => ['Sports', 'Outdoor activities', 'Music', 'Creative arts', 'Reading', 'Gaming', 'Cooking', 'Volunteering'],
];
