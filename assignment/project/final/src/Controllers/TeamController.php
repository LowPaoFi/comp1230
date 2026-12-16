<?php
declare(strict_types=1);

namespace App\Controllers;

use App\View;

final class TeamController
{
    public function show(): void
    {
        // Add each member's YouTube link here when the video is ready (Phase 3, video).
        $videos = [
            '101583669' => '',
            '101630641' => '',
            '101606486' => '',
        ];

        $people = [
            ['name' => 'Krish Bhatia',          'student_id' => '101583669'],
            ['name' => 'Christian Paolo Leal',  'student_id' => '101630641'],
            ['name' => 'Derrick Smith',         'student_id' => '101606486'],
        ];

        $members = [];
        foreach ($people as $p) {
            $copy = 'https://f6' . substr($p['student_id'], 3) . '.gblearn.com/comp1230/assignments/project/';
            $members[] = [
                'name'       => $p['name'],
                'student_id' => $p['student_id'],
                'copy'       => $copy,
                'declarations' => [
                    'Phase 1' => $copy . 'aud-phase1.pdf',
                    'Phase 2' => $copy . 'aud-phase2.pdf',
                    'Phase 3' => $copy . 'aud-phase3.pdf',
                    'Video'   => $copy . 'aud-video.pdf',
                ],
                'video' => $videos[$p['student_id']] ?? '',
            ];
        }

        View::render('team', [
            'title'   => 'Team',
            'team'    => '15',
            'section' => 'CRN 11547',
            'members' => $members,
        ]);
    }
}
