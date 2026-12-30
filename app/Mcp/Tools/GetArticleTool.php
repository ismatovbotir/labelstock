<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\News;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('One article in full: every language, pictures still to be uploaded and views in the last 30 days.')]
class GetArticleTool extends OwnerTool
{
    use ArticleData;

    protected function run(Request $request, User $admin): Response
    {
        $news = $this->findArticle($request);

        return $news ? Response::json($this->describe($news, full: true)) : Response::error('Article not found.');
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->findFields($schema);
    }
}
