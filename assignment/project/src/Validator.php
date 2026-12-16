<?php
declare(strict_types=1);

namespace App;

/** The field rules of Phases 1 and 2 (brief §4.3 and §4.5). Returns the values and the errors. */
final class Validator
{
    /** @return array{0: array<string,string>, 1: string[]} */
    public static function registration(array $post): array
    {
        $str = static fn (string $k): string => isset($post[$k]) && is_string($post[$k]) ? $post[$k] : '';

        $values = ['username' => trim($str('username')), 'display_name' => trim($str('display_name'))];
        $password = $str('password');
        $confirm = $str('password_confirm');
        $errors = [];

        if ($values['username'] === '') {
            $errors[] = 'Username is required.';
        } elseif (mb_strlen($values['username']) < 3 || mb_strlen($values['username']) > 20
            || !preg_match('/^[a-z0-9_]+$/', $values['username'])) {
            $errors[] = 'Username must be 3 to 20 characters: lowercase letters, digits and _ only.';
        }

        if ($values['display_name'] === '') {
            $errors[] = 'Display name is required.';
        } elseif (mb_strlen($values['display_name']) > 50) {
            $errors[] = 'Display name must be 50 characters or fewer.';
        }

        if ($password === '') {
            $errors[] = 'Password is required.';
        } elseif (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $errors[] = 'The two passwords must be the same.';
        }

        return [$values, $errors];
    }

    /** @return array{0: array<string,string>, 1: string[]} */
    public static function group(array $post): array
    {
        $str = static fn (string $k): string => isset($post[$k]) && is_string($post[$k]) ? trim($post[$k]) : '';

        $values = [
            'course_code' => strtoupper($str('course_code')),
            'title'       => $str('title'),
            'description' => $str('description'),
            'meets_at'    => $str('meets_at'),
            'location'    => $str('location'),
            'capacity'    => $str('capacity'),
        ];
        $errors = [];

        if (!preg_match('/^[A-Z]{4}[0-9]{4}$/', $values['course_code'])) {
            $errors[] = 'Course code must be 4 letters and 4 digits, like COMP1230.';
        }

        $titleLength = mb_strlen($values['title']);
        if ($titleLength < 3 || $titleLength > 80) {
            $errors[] = 'Title must be 3 to 80 characters.';
        }

        if ($values['description'] === '') {
            $errors[] = 'Description is required.';
        } elseif (mb_strlen($values['description']) > 1000) {
            $errors[] = 'Description must be 1000 characters or fewer.';
        }

        if (!self::validDateTime($values['meets_at'])) {
            $errors[] = 'Enter a real date and time for when the group meets.';
        }

        if ($values['location'] === '' || mb_strlen($values['location']) > 80) {
            $errors[] = 'Location is required and must be 80 characters or fewer.';
        }

        if (!ctype_digit($values['capacity']) || strlen($values['capacity']) > 2
            || (int) $values['capacity'] < 2 || (int) $values['capacity'] > 10) {
            $errors[] = 'Capacity must be a whole number from 2 to 10.';
        }

        return [$values, $errors];
    }

    /** A datetime-local value: 2026-11-20T15:00 (length 16, digits, real date, hour 00-23, minute 00-59). */
    private static function validDateTime(string $value): bool
    {
        if (strlen($value) !== 16 || !preg_match('/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/', $value, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[4] <= 23 && (int) $m[5] <= 59;
    }

    /** '2026-11-20T15:00' -> '2026-11-20 15:00:00' */
    public static function meetsForDatabase(string $value): string
    {
        return str_replace('T', ' ', $value) . ':00';
    }

    /** '2026-11-20 15:00:00' -> '2026-11-20T15:00' */
    public static function meetsForForm(string $value): string
    {
        return str_replace(' ', 'T', substr($value, 0, 16));
    }
}
