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
#[Description('Change an article (by id or slug). Send only the fields to change; an empty text removes that language. A public article changes on the site at once. The address stays the same.')]
class UpdateArticleTool extends OwnerTool
{
    use ArticleData;

    protected function run(Request $request, User $admin): Response
    {
        $news = $this->findArticle($request);
        if (! $news) {
            return Response::error('Article not found.');
        }
        $data = array_intersect_key($request->validate($this->textRules(new: false)), $request->all());
        if ($data === []) {
            return Response::error('Nothing to change: send at least one text field or published_at.');
        }
        $this->fillTexts($news, $data);
        $news->save();
        $this->audit($admin, 'article updated', ['news_id' => $news->id, 'fields' => array_keys($data)]);

        return Response::json(['updated' => array_keys($data)] + $this->describe($news, full: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->findFields($schema) + $this->textFields($schema, new: false);
    }
}
