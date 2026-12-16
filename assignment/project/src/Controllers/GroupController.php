<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\GroupModel;
use App\Models\MembershipModel;
use App\Validator;
use App\View;

final class GroupController
{
    private const FORBIDDEN_TEXT = 'You can only change your own study groups.';

    public function home(): void
    {
        View::render('home', [
            'title'  => 'Study groups',
            'groups' => (new GroupModel())->all(),
            'userId' => currentUserId(),
        ]);
    }

    public function show(int $id): void
    {
        $group = (new GroupModel())->find($id);
        if ($group === null) {
            ErrorController::notFound();
            return;
        }

        $members = new MembershipModel();
        $userId = currentUserId();

        View::render('group-show', [
            'title'    => (string) $group['title'],
            'group'    => $group,
            'members'  => $members->members($id),
            'userId'   => $userId,
            'isOwner'  => $userId !== null && (int) $group['owner_id'] === $userId,
            'isMember' => $userId !== null && $members->isMember($id, $userId),
        ]);
    }

    public function showCreate(): void
    {
        requireLogin();
        View::render('group-form', [
            'title'  => 'Add a study group',
            'heading' => 'Add a study group',
            'action' => url('/groups/add'),
            'button' => 'Add group',
            'values' => ['course_code' => '', 'title' => '', 'description' => '', 'meets_at' => '', 'location' => '', 'capacity' => '4'],
            'errors' => [],
        ]);
    }

    public function create(): void
    {
        requireLogin();
        [$values, $errors] = Validator::group($_POST);

        if ($errors === []) {
            $id = (new GroupModel())->create($values, (int) currentUserId());
            logEvent('info', 'group created', ['group_id' => $id]);
            redirect('/');
        }

        View::render('group-form', [
            'title'  => 'Add a study group',
            'heading' => 'Add a study group',
            'action' => url('/groups/add'),
            'button' => 'Add group',
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    public function showEdit(int $id): void
    {
        requireLogin();
        $group = $this->ownedGroup($id);
        if ($group === null) {
            return;
        }

        View::render('group-form', [
            'title'  => 'Edit study group',
            'heading' => 'Edit study group',
            'action' => url('/groups/' . $id . '/edit'),
            'button' => 'Save changes',
            'values' => [
                'course_code' => (string) $group['course_code'],
                'title'       => (string) $group['title'],
                'description' => (string) $group['description'],
                'meets_at'    => Validator::meetsForForm((string) $group['meets_at']),
                'location'    => (string) $group['location'],
                'capacity'    => (string) $group['capacity'],
            ],
            'errors' => [],
        ]);
    }

    public function update(int $id): void
    {
        requireLogin();
        $group = $this->ownedGroup($id);          // login, then exists (404), then owner (403)
        if ($group === null) {
            return;
        }

        [$values, $errors] = Validator::group($_POST);

        if ($errors === []) {
            (new GroupModel())->update($id, (int) currentUserId(), $values);
            logEvent('info', 'group changed', ['group_id' => $id]);
            redirect('/');
        }

        View::render('group-form', [
            'title'  => 'Edit study group',
            'heading' => 'Edit study group',
            'action' => url('/groups/' . $id . '/edit'),
            'button' => 'Save changes',
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    public function delete(int $id): void
    {
        requireLogin();
        $group = $this->ownedGroup($id);
        if ($group === null) {
            return;
        }

        (new GroupModel())->delete($id, (int) currentUserId());
        logEvent('info', 'group deleted', ['group_id' => $id]);
        redirect('/');
    }

    public function myGroups(): void
    {
        requireLogin();
        $userId = (int) currentUserId();
        $groups = new GroupModel();

        View::render('my-groups', [
            'title'  => 'My groups',
            'userId' => $userId,
            'owned'  => $groups->ownedBy($userId),
            'joined' => $groups->joinedBy($userId),
        ]);
    }

    /** GET /groups/{id}/members.csv — the owner downloads the member list. */
    public function membersCsv(int $id): void
    {
        requireLogin();
        $group = $this->ownedGroup($id);
        if ($group === null) {
            return;
        }

        $rows = [];
        foreach ((new MembershipModel())->members($id) as $member) {
            $rows[] = [(string) $member['display_name'], (string) $member['joined_at']];
        }
        respondCsv('group-' . $id . '-members.csv', ['display_name', 'joined_at'], $rows);
    }

    /**
     * The group, if it exists and the logged-in user owns it. Otherwise the 404 or 403
     * page is already sent and null is returned. The owner comes from the database.
     *
     * @return array<string,mixed>|null
     */
    private function ownedGroup(int $id): ?array
    {
        $group = (new GroupModel())->find($id);
        if ($group === null) {
            ErrorController::notFound();
            return null;
        }
        if ((int) $group['owner_id'] !== currentUserId()) {
            ErrorController::forbidden(self::FORBIDDEN_TEXT);
            return null;
        }
        return $group;
    }
}
