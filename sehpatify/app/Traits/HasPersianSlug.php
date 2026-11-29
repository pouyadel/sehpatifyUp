<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasPersianSlug
{
    protected static function bootHasPersianSlug(): void
    {
        static::creating(function (Model $model) {
            if (empty($model->slug)) {
                $model->slug = $model->generateUniqueSlug();
            }
        });

        static::updating(function (Model $model) {
            if (empty($model->slug)) {
                $model->slug = $model->generateUniqueSlug();
            }
        });
    }

    public function slugSourceText(): string
    {
        return (string) ($this->title ?? $this->name ?? '');
    }

    public function generateUniqueSlug(?string $source = null): string
    {
        $raw = $source ?? $this->slugSourceText();
        $baseSlug = self::makePersianSlug($raw);

        if ($baseSlug === '') {
            $baseSlug = 'item-' . ($this->id ?? time());
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            static::where('slug', $slug)
                ->when($this->exists, fn ($q) => $q->where($this->getKeyName(), '!=', $this->getKey()))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public static function makePersianSlug(string $text): string
    {
        $text = str_replace(
            ['ي', 'ك', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['ی', 'ک', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $text
        );

        // تبدیل نیم‌فاصله به خط تیره
        $text = preg_replace('/\x{200C}+/u', '-', $text);
        // حفظ حروف فارسی/انگلیسی، اعداد، فاصله و خط تیره
        $text = preg_replace('/[^\p{L}\p{N}\s\-]+/u', '', $text);
        // تبدیل فاصله‌ها و خط‌تیره‌های پشت‌سرهم به یک خط تیره
        $text = preg_replace('/[\s\-]+/u', '-', trim($text));

        return mb_strtolower(trim($text, '-'), 'UTF-8');
    }
}