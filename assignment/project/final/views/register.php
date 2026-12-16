<h1>Register</h1>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endforeach; ?>

<form action="<?= e(url('/register')) ?>" method="post">
    <?= csrfField() ?>
    <p>
        <label>Username (3 to 20: a-z, 0-9, _)<br>
            <input type="text" name="username" value="<?= e($values['username']) ?>" autocomplete="username">
        </label>
    </p>
    <p>
        <label>Display name<br>
            <input type="text" name="display_name" value="<?= e($values['display_name']) ?>">
        </label>
    </p>
    <p>
        <label>Password (at least 8 characters)<br>
            <input type="password" name="password" autocomplete="new-password">
        </label>
    </p>
    <p>
        <label>Confirm password<br>
            <input type="password" name="password_confirm" autocomplete="new-password">
        </label>
    </p>
    <button type="submit">Register</button>
</form>
<p>Already have an account? <a href="<?= e(url('/login')) ?>">Log in</a>.</p>
