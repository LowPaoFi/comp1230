<h1><?= e($heading) ?></h1>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endforeach; ?>

<form action="<?= e($action) ?>" method="post">
    <?= csrfField() ?>
    <p>
        <label>Course code<br>
            <input type="text" name="course_code" value="<?= e($values['course_code']) ?>" placeholder="COMP1230">
        </label>
    </p>
    <p>
        <label>Title<br>
            <input type="text" name="title" value="<?= e($values['title']) ?>">
        </label>
    </p>
    <p>
        <label>Description<br>
            <textarea name="description" rows="4"><?= e($values['description']) ?></textarea>
        </label>
    </p>
    <p>
        <label>Meets at<br>
            <input type="datetime-local" name="meets_at" value="<?= e($values['meets_at']) ?>">
        </label>
    </p>
    <p>
        <label>Location<br>
            <input type="text" name="location" value="<?= e($values['location']) ?>" placeholder="Library, room 2 or Online">
        </label>
    </p>
    <p>
        <label>Capacity (2 to 10)<br>
            <input type="number" name="capacity" min="2" max="10" value="<?= e($values['capacity']) ?>">
        </label>
    </p>
    <button type="submit"><?= e($button) ?></button>
</form>
