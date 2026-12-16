<h1>Log in</h1>

<div class="test-accounts">
    <strong>Test accounts</strong> (password for both: <code>Study-1230</code>)
    <ul>
        <li><code>tester1</code> — Tester One</li>
        <li><code>tester2</code> — Tester Two</li>
    </ul>
</div>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endforeach; ?>

<form action="<?= e(url('/login')) ?>" method="post">
    <?= csrfField() ?>
    <p>
        <label>Username<br>
            <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username">
        </label>
    </p>
    <p>
        <label>Password<br>
            <input type="password" name="password" autocomplete="current-password">
        </label>
    </p>
    <button type="submit">Log in</button>
</form>
<p>Need an account? <a href="<?= e(url('/register')) ?>">Register</a>.</p>
