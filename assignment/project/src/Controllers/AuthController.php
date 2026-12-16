<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use App\Validator;
use App\View;

final class AuthController
{
    public function showRegister(): void
    {
        View::render('register', [
            'title' => 'Register', 'values' => ['username' => '', 'display_name' => ''], 'errors' => [],
        ]);
    }

    public function register(): void
    {
        [$values, $errors] = Validator::registration($_POST);

        if ($errors === []) {
            $hash = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
            $id = (new UserModel())->create($values['username'], $values['display_name'], $hash);

            if ($id === null) {
                $errors[] = 'That username is already taken.';
            } else {
                loginUser($id, $values['username'], $values['display_name']);
                redirect('/');
            }
        }

        // Show the form again: keep what was typed (never the passwords), save nothing.
        View::render('register', ['title' => 'Register', 'values' => $values, 'errors' => $errors]);
    }

    public function showLogin(): void
    {
        View::render('login', ['title' => 'Log in', 'username' => '', 'errors' => []]);
    }

    public function login(): void
    {
        $username = input('username');
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

        $user = (new UserModel())->findByUsername($username);

        // A wrong username and a wrong password give the same message.
        if ($user !== null && password_verify($password, (string) $user['password_hash'])) {
            loginUser((int) $user['id'], (string) $user['username'], (string) $user['display_name']);
            redirect('/');
        }

        View::render('login', [
            'title' => 'Log in', 'username' => $username, 'errors' => ['Username or password is incorrect.'],
        ]);
    }

    public function logout(): void
    {
        logoutUser();
        redirect('/');
    }
}
