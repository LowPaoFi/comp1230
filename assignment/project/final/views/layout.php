<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> – Study Group Finder</title>
    <link rel="stylesheet" href="<?= e(url('/style.css')) ?>">
</head>
<body>
<header>
    <nav>
        <a href="<?= e(url('/')) ?>">Home</a>
        <a href="<?= e(url('/team')) ?>">Team</a>
        <?php if ($userName !== null): ?>
            <a href="<?= e(url('/my-groups')) ?>">My groups</a>
            <a href="<?= e(url('/groups/add')) ?>">Add a group</a>
            <span class="who">Logged in as <?= e($userName) ?></span>
            <form action="<?= e(url('/logout')) ?>" method="post" class="inline">
                <?= csrfField() ?>
                <button type="submit">Log out</button>
            </form>
        <?php else: ?>
            <a href="<?= e(url('/login')) ?>">Log in</a>
            <a href="<?= e(url('/register')) ?>">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php foreach ($flash as $message): ?>
        <p class="error"><?= e($message) ?></p>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer>
    <p>COMP1230 Study Groups — Team 15</p>
</footer>
</body>
</html>
