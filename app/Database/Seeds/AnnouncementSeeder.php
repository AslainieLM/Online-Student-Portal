<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'title'      => 'Welcome to MARUHOM LMS',
                'content'    => 'We are excited to announce the launch of our new Learning Management System. This platform will help students and teachers collaborate more effectively. Please explore all the features and let us know if you have any questions.',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'title'      => 'Midterm Examinations Schedule',
                'content'    => 'The midterm examinations will be conducted from October 20-25, 2025. Please check your respective course sections for detailed schedules. Make sure to prepare well and arrive 15 minutes before the exam starts.',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'title'      => 'System Maintenance Notice',
                'content'    => 'Please be informed that the system will undergo scheduled maintenance on October 18, 2025, from 10:00 PM to 2:00 AM. During this period, the platform will be temporarily unavailable. We apologize for any inconvenience.',
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];

        $this->db->table('announcements')->insertBatch($data);
    }
}
