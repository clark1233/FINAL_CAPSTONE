<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/faculty-signup.php');
}
verify_csrf();

$nameInput = $_POST['name'] ?? '';
$emailInput = $_POST['email'] ?? '';
$passwordInput = $_POST['password'] ?? '';
$name = is_string($nameInput) ? cleanText($nameInput, 80) : '';
$email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
$password = is_string($passwordInput) ? $passwordInput : '';

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    redirect('/faculty-signup.php?error=Please+fill+all+fields+correctly');
}
$passwordError = validatePassword($password);
if ($passwordError !== null) {
    redirect('/faculty-signup.php?error=' . urlencode($passwordError));
}

$regError = mutateData(function (&$data) use ($name, $email, $password) {
    foreach ($data['users'] as $user) {
        if (strtolower($user['email'] ?? '') === $email) {
            return ['__save' => false, 'result' => 'Email already registered'];
        }
    }

    $data['users'][] = [
        'name' => $name,
        'id_number' => '',
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'faculty',
        'account_type' => 'faculty',
        'status' => 'pending',
        'profile_image' => '',
    ];
    appendActivityToData($data, 'faculty_registration_pending', 'Faculty/staff registration pending admin approval', $email);
    return null;
});

if ($regError !== null) {
    redirect('/faculty-signup.php?error=' . urlencode($regError));
}

redirect('/faculty-signin.php?success=Registration+submitted.+Please+wait+for+admin+approval+before+signing+in.');
