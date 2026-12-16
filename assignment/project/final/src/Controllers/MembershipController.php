<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\GroupModel;
use App\Models\MembershipModel;

final class MembershipController
{
    public function join(int $id): void
    {
        requireLogin();
        if ((new GroupModel())->find($id) === null) {
            ErrorController::notFound();
            return;
        }

        $result = (new MembershipModel())->join($id, (int) currentUserId());

        if ($result === 'full') {
            addFlashError('This study group is full.');
        } elseif ($result === 'already') {
            addFlashError('You are already a member of this study group.');
        } elseif ($result === 'missing') {
            ErrorController::notFound();
            return;
        }
        redirect('/groups/' . $id);
    }

    public function leave(int $id): void
    {
        requireLogin();
        $group = (new GroupModel())->find($id);
        if ($group === null) {
            ErrorController::notFound();
            return;
        }

        $userId = (int) currentUserId();
        if ((int) $group['owner_id'] === $userId) {
            addFlashError('The owner cannot leave their own study group.');
        } elseif (!(new MembershipModel())->leave($id, $userId)) {
            addFlashError('You are not a member of this study group.');
        }
        redirect('/groups/' . $id);
    }
}
