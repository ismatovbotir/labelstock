<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Base of every tool. The server is reached only over SSH, so the server login is the lock; each action is still done as a
 * real super admin (MCP_ADMIN_EMAIL, else ADMIN_EMAIL), and changes are written to the log.
 */
abstract class OwnerTool extends Tool
{
    abstract protected function run(Request $request, User $admin): Response;

    /** "ListArticlesTool" → "list-articles" (the names used in the server's instructions). */
    public function name(): string
    {
        return Str::beforeLast(parent::name(), '-tool');
    }

    public function handle(Request $request): Response
    {
        $email = strtolower(trim((string) config('labelstock.mcp_admin_email')));
        $admin = $email !== '' ? User::where('email', $email)->first() : null;
        if (! $admin?->isSuperAdmin()) {
            return Response::error('Not set up: MCP_ADMIN_EMAIL (or ADMIN_EMAIL) in .env must be the email of a super admin.');
        }

        return $this->run($request, $admin);
    }

    protected function audit(User $admin, string $action, array $context = []): void
    {
        Log::info('MCP '.$action, ['admin_id' => $admin->id] + $context);
    }
}
