<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\News;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create an article as a hidden draft (title_uz and body_uz are required; send en, ru and zh too). The address is made from the Uzbek title and never changes. Publish it later with set-article-visibility.')]
class CreateArticleTool extends OwnerTool
{
    use ArticleData;

    protected function run(Request $request, User $admin): Response
    {
        $data = $request->validate($this->textRules(new: true));
        if (News::where('title', trim($data['title_uz']))->exists()) {
            return Response::error('An article with this Uzbek title already exists. Change that one, or use another title.');
        }
        $news = new News(['body' => '']);
        $this->fillTexts($news, $data);
        $news->is_active = false;
        $news->author_id = $admin->id;
        $news->save();
        $this->audit($admin, 'article created', ['news_id' => $news->id]);

        return Response::json(['created' => true] + $this->describe($news, full: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->textFields($schema, new: true);
    }
}
