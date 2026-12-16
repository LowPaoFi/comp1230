<h1>Team <?= e($team) ?> (Section: <?= e($section) ?>)</h1>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Member</th>
        <th>Student ID</th>
        <th>Copy</th>
        <th>AI declarations</th>
        <th>Video</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($members as $member): ?>
        <tr>
            <td><?= e($member['name']) ?></td>
            <td><?= e($member['student_id']) ?></td>
            <td><a href="<?= e($member['copy']) ?>">Copy</a></td>
            <td>
                <?php foreach ($member['declarations'] as $label => $link): ?>
                    <a href="<?= e($link) ?>"><?= e($label) ?></a><br>
                <?php endforeach; ?>
            </td>
            <td>
                <?php if ($member['video'] !== ''): ?>
                    <a href="<?= e($member['video']) ?>">Video</a>
                <?php else: ?>
                    Not added yet
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
