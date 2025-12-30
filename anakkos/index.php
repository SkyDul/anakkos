<?php
/**
 * AnakKos - Entry Point
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/classes/User.php';

// Check if logged in
if (isLoggedIn()) {
    $user = User::current();
    
    // Check onboarding status
    if ($user && !$user->isOnboardingComplete()) {
        redirect(APP_URL . '/pages/onboarding');
    }
    
    redirect(APP_URL . '/pages/dashboard');
} else {
    redirect(APP_URL . '/landing');
}

