<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/signup.php');
}
verify_csrf();

$nameInput = $_POST['name'] ?? '';
$idNumberInput = $_POST['id_number'] ?? '';
$emailInput = $_POST['email'] ?? '';
$passwordInput = $_POST['password'] ?? '';
$name = is_string($nameInput) ? cleanText($nameInput, 80) : '';
$idNumber = is_string($idNumberInput) ? strtoupper(trim($idNumberInput)) : '';
$email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
$password = is_string($passwordInput) ? $passwordInput : '';

if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || $idNumber === '') {
    redirect('/signup.php?error=Please+fill+all+fields+correctly');
}
$passwordError = validatePassword($password);
if ($passwordError !== null) {
    redirect('/signup.php?error=' . urlencode($passwordError));
}

if (!preg_match('/^SCC-\d{2}-\d{8}$/', $idNumber)) {
    redirect('/signup.php?error=ID+Number+must+follow+format+SCC-24-00020165');
}

$regError = mutateData(function (&$data) use ($name, $idNumber, $email, $password) {
    foreach ($data['users'] as $u) {
        if (strtolower($u['email'] ?? '') === $email) {
            return ['__save' => false, 'result' => 'Email already registered'];
        }
        if (strtoupper($u['id_number'] ?? '') === $idNumber) {
            return ['__save' => false, 'result' => 'ID Number already registered'];
        }
    }

    $data['users'][] = [
        'name' => $name,
        'id_number' => $idNumber,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'user',
        'account_type' => 'student',
        'status' => 'pending',
        'profile_image' => '',
    ];
    appendActivityToData($data, 'user_registration_pending', 'New registration pending approval', $email);
    return null;
});

if ($regError !== null) {
    redirect('/signup.php?error=' . urlencode($regError));
}

redirect('/signin.php?success=Registration+submitted.+Please+wait+for+admin+approval+before+signing+in.');