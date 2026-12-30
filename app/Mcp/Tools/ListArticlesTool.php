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
#[Description('List articles, newest first: titles, status (public, scheduled, hidden), publish time and languages without a text. Use get-article for the full text.')]
class ListArticlesTool extends OwnerTool
{
    use ArticleData;

    protected function run(Request $request, User $admin): Response
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:all,public,not_public'], 'limit' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $words = mb_strtolower(trim((string) ($data['search'] ?? '')));
        // Titles in other languages are JSON with \u escapes, so the words are looked for in PHP (there are few articles).
        $all = News::latest('published_at')->latest('id')->get()
            ->filter(fn (News $n) => match ($data['status'] ?? 'all') {
                'public' => $n->isPublished(), 'not_public' => ! $n->isPublished(), default => true,
            })
            ->filter(fn (News $n) => $words === '' || str_contains(mb_strtolower(implode("\n", $n->translationsOf('title'))), $words));

        return Response::json(['total' => $all->count(), 'articles' => $all->take((int) ($data['limit'] ?? 30))->map(fn (News $n) => $this->describe($n))->values()->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Words in the title, any language.'),
            'status' => $schema->string()->enum(['all', 'public', 'not_public'])->description('not_public = hidden or scheduled.'),
            'limit' => $schema->integer()->min(1)->max(100)->description('How many to return (default 30).'),
        ];
    }
}
