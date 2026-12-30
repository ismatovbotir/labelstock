<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\News;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Delete an article and its pictures for good. It cannot be brought back: prefer set-article-visibility with visible = false. Only a hidden article can be deleted.')]
class DeleteArticleTool extends OwnerTool
{
    use ArticleData;

    protected function run(Request $request, User $admin): Response
    {
        $news = $this->findArticle($request);
        if (! $news) {
            return Response::error('Article not found.');
        }
        if ($news->is_active) {
            return Response::error('This article is public or scheduled. Hide it first with set-article-visibility, then delete it.');
        }
        $news->delete();
        $this->audit($admin, 'article deleted', ['news_id' => $news->id, 'slug' => $news->slug]);

        return Response::json(['deleted' => true, 'id' => $news->id, 'slug' => $news->slug]);
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->findFields($schema);
    }
}
