<h1><?= e($group['title']) ?></h1>

<dl>
    <dt>Course</dt><dd><?= e($group['course_code']) ?></dd>
    <dt>Description</dt><dd><?= e($group['description']) ?></dd>
    <dt>When</dt><dd><?= e($group['meets_at']) ?></dd>
    <dt>Where</dt><dd><?= e($group['location']) ?></dd>
    <dt>Capacity</dt><dd><?= e($group['capacity']) ?></dd>
    <dt>Places left</dt><dd><?= e($group['places_left']) ?></dd>
    <dt>Created by</dt><dd><?= e($group['owner_name']) ?></dd>
</dl>

<h2>Members</h2>
<ul>
    <?php foreach ($members as $member): ?>
        <li><?= e($member['display_name']) ?></li>
    <?php endforeach; ?>
</ul>

<?php if ($userId !== null && !$isMember): ?>
    <form action="<?= e(url('/groups/' . (int) $group['id'] . '/join')) ?>" method="post">
        <?= csrfField() ?>
        <button type="submit">Join</button>
    </form>
<?php elseif ($userId !== null && $isMember && !$isOwner): ?>
    <form action="<?= e(url('/groups/' . (int) $group['id'] . '/leave')) ?>" method="post">
        <?= csrfField() ?>
        <button type="submit">Leave</button>
    </form>
<?php endif; ?>

<?php if ($isOwner): ?>
    <p><a href="<?= e(url('/groups/' . (int) $group['id'] . '/members.csv')) ?>">Download members (CSV)</a></p>
<?php endif; ?>
