<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\GroupModel;

final class ApiController
{
    /** GET /api/groups/upcoming — JSON only: no layout, no HTML. */
    public function upcoming(): void
    {
        $data = [];
        foreach ((new GroupModel())->upcoming() as $row) {
            $data[] = [
                'id'          => (int) $row['id'],
                'course_code' => (string) $row['course_code'],
                'title'       => (string) $row['title'],
                'meets_at'    => (string) $row['meets_at'],
                'location'    => (string) $row['location'],
                'capacity'    => (int) $row['capacity'],
                'places_left' => (int) $row['places_left'],
                'owner'       => (string) $row['owner'],
            ];
        }
        respondJson(['data' => $data]);
    }
}
