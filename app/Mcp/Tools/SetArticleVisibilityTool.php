<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\News;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Publish an article (visible = true) or hide it (false). An article with a future publish time appears at that time; without one it is published now.')]
class SetArticleVisibilityTool extends OwnerTool
{
    use ArticleData;

    protected function run(Request $request, User $admin): Response
    {
        $visible = (bool) $request->validate(['visible' => ['required', 'boolean']])['visible'];
        $news = $this->findArticle($request);
        if (! $news) {
            return Response::error('Article not found.');
        }
        $news->is_active = $visible;
        if ($visible) {
            $news->published_at ??= now();
        }
        $news->save();
        $this->audit($admin, $visible ? 'article published' : 'article hidden', ['news_id' => $news->id]);

        return Response::json($this->describe($news));
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->findFields($schema) + ['visible' => $schema->boolean()->required()->description('true = publish, false = hide.')];
    }
}
