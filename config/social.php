<?php

/*
 * Social media profiles shown in the site footer.
 *
 * Each link appears only when its address is set in the environment, so the
 * footer never points at a bare facebook.com or twitter.com placeholder. With
 * none set, the whole "Social media" block is left out.
 *
 * Environment keys: SOCIAL_FACEBOOK_URL, SOCIAL_INSTAGRAM_URL,
 * SOCIAL_LINKEDIN_URL, SOCIAL_X_URL.
 */

return [
    'links' => [
        'facebook' => ['label' => 'Facebook', 'icon' => 'bi-facebook', 'url' => env('SOCIAL_FACEBOOK_URL')],
        'instagram' => ['label' => 'Instagram', 'icon' => 'bi-instagram', 'url' => env('SOCIAL_INSTAGRAM_URL')],
        'linkedin' => ['label' => 'LinkedIn', 'icon' => 'bi-linkedin', 'url' => env('SOCIAL_LINKEDIN_URL')],
        'x' => ['label' => 'X (Twitter)', 'icon' => 'bi-twitter', 'url' => env('SOCIAL_X_URL')],
    ],
];
