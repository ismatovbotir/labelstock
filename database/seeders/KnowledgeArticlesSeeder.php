<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;

/**
 * Knowledge articles (guides by product and industry, real cases from history) in uz/en/ru/zh, published as
 * News. Content lives in database/seeders/data/articles.json. Safe to run again: articles are matched by slug
 * and existing ones are left as the admin edited them.
 *   php artisan db:seed --class=KnowledgeArticlesSeeder
 */
class KnowledgeArticlesSeeder extends Seeder
{
    public function run(): void
    {
        $articles = json_decode((string) file_get_contents(database_path('seeders/data/articles.json')), true, flags: JSON_THROW_ON_ERROR);
        $count = count($articles);

        foreach ($articles as $i => $a) {
            if (News::where('slug', $a['slug'])->exists()) {
                continue;
            }
            $news = new News(['is_active' => true]);
            $news->slug = $a['slug'];
            // Oldest first, one day apart, so the list reads newest = last in the file.
            $news->published_at = now()->subDays($count - $i)->setTime(10, 0);
            foreach (['title', 'excerpt', 'body'] as $field) {
                $news->setTranslations($field, [
                    'uz' => $a['uz'][$field], 'en' => $a['en'][$field], 'ru' => $a['ru'][$field], 'zh' => $a['zh'][$field],
                ]);
            }
            $news->save();
        }
    }
}
