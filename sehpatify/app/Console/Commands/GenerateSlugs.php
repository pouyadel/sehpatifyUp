<?php

namespace App\Console\Commands;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use Illuminate\Console\Command;

class GenerateSlugs extends Command
{
    protected $signature = 'slugs:generate {--force : بازسازی اسلاگ تمام رکوردها}';
    protected $description = 'تولید خودکار اسلاگ سئوفرندلی فارسی برای تمام جداول موزیک';

    public function handle(): int
    {
        $models = [
            'آهنگ‌ها (Track)'        => Track::class,
            'خواننده‌ها (Artist)'    => Artist::class,
            'آلبوم‌ها (Album)'       => Album::class,
            'پلی‌لیست‌ها (Playlist)' => Playlist::class,
            'ژانرها (Genre)'         => Genre::class,
        ];

        $force = $this->option('force');

        foreach ($models as $label => $modelClass) {
            $query = $modelClass::query();
            if (!$force) {
                $query->where(function ($q) {
                    $q->whereNull('slug')->orWhere('slug', '');
                });
            }

            $count = 0;
            $query->chunkById(100, function ($items) use (&$count) {
                foreach ($items as $item) {
                    $item->slug = $item->generateUniqueSlug();
                    $item->timestamps = false;
                    $item->saveQuietly();
                    $count++;
                }
            });

            $this->info("{$label}: {$count} اسلاگ ساخته شد.");
        }

        $this->info('تمام اسلاگ‌ها با موفقیت ساخته شدند.');
        return self::SUCCESS;
    }
}