<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Task;
use Carbon\Carbon;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $tasks = [
            [
                'title' => 'Laporan Praktikum PWA',
                'description' => 'Buat aplikasi PWA dengan push notification',
                'category' => 'Pemrograman Web Lanjut',
                'status' => 'Sedang Dikerjakan',
                'deadline' => Carbon::now()->addDays(1),
            ],
            [
                'title' => 'Wireframe Aplikasi Mobile',
                'description' => 'Design wireframe untuk aplikasi task manager',
                'category' => 'Desain UI/UX',
                'status' => 'Belum Mulai',
                'deadline' => Carbon::now()->addDays(6),
            ],
            [
                'title' => 'Unit Testing Modul Login',
                'description' => 'Test semua case untuk modul authentication',
                'category' => 'Pengujian Perangkat Lunak',
                'status' => 'Belum Mulai',
                'deadline' => Carbon::now()->addDays(3),
            ],
            [
                'title' => 'Analisis Regresi Dataset Nilai',
                'description' => 'Analisis menggunakan Python dan visualisasi data',
                'category' => 'Statistika',
                'status' => 'Selesai',
                'deadline' => Carbon::now()->subDays(1),
            ],
            [
                'title' => 'Endpoint REST API CRUD Produk',
                'description' => 'Buat API untuk manajemen produk',
                'category' => 'Pemrograman API',
                'status' => 'Sedang Dikerjakan',
                'deadline' => Carbon::now()->addDays(8),
            ],
            [
                'title' => 'Build APK Flutter To-Do App',
                'description' => 'Compile dan test aplikasi di device',
                'category' => 'Pemrograman Mobile',
                'status' => 'Belum Mulai',
                'deadline' => Carbon::now()->addDays(10),
            ],
        ];

        foreach ($tasks as $task) {
            Task::create($task);
        }
    }
}