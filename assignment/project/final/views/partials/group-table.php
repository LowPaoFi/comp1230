<?php /** Expects $groups (rows) and $userId (int|null). Shared by the home page and My groups. */ ?>
<table>
    <thead>
    <tr>
        <th>Course</th>
        <th>Title</th>
        <th>When</th>
        <th>Where</th>
        <th>Capacity</th>
        <th>Places left</th>
        <th>Created by</th>
        <?php if ($userId !== null): ?><th>Actions</th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($groups as $group): ?>
        <tr>
            <td><?= e($group['course_code']) ?></td>
            <td><a href="<?= e(url('/groups/' . (int) $group['id'])) ?>"><?= e($group['title']) ?></a></td>
            <td><?= e($group['meets_at']) ?></td>
            <td><?= e($group['location']) ?></td>
            <td><?= e($group['capacity']) ?></td>
            <td><?= e($group['places_left']) ?></td>
            <td><?= e($group['owner_name']) ?></td>
            <?php if ($userId !== null): ?>
                <td>
                    <?php if ((int) $group['owner_id'] === $userId): ?>
                        <a href="<?= e(url('/groups/' . (int) $group['id'] . '/edit')) ?>">Edit</a>
                        <form action="<?= e(url('/groups/' . (int) $group['id'] . '/delete')) ?>" method="post" class="inline">
                            <?= csrfField() ?>
                            <button type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
