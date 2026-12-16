<h1>My groups</h1>

<h2>Groups I own</h2>
<?php if ($owned === []): ?>
    <p>You do not own any study groups yet.</p>
<?php else: ?>
    <div class="table-wrap"><?php App\View::partial('group-table', ['groups' => $owned, 'userId' => $userId]); ?></div>
<?php endif; ?>

<h2>Groups I joined</h2>
<?php if ($joined === []): ?>
    <p>You have not joined any other study groups yet.</p>
<?php else: ?>
    <div class="table-wrap"><?php App\View::partial('group-table', ['groups' => $joined, 'userId' => $userId]); ?></div>
<?php endif; ?>
