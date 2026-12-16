<h1>Study groups</h1>
<?php if ($groups === []): ?>
    <p>No study groups yet.</p>
<?php else: ?>
    <div class="table-wrap"><?php App\View::partial('group-table', ['groups' => $groups, 'userId' => $userId]); ?></div>
<?php endif; ?>
