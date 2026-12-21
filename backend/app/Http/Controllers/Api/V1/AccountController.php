<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RejectRevokedSession;
use App\Http\Resources\DataExportResource;
use App\Jobs\ExportAccountData;
use App\Mail\AccountDeletedMail;
use App\Models\DataExport;
use App\Models\User;
use App\Services\Account\AccountDeleter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Dados da própria conta (LGPD): exportar e excluir. Vale para a pessoa, não para um estúdio.
 */
class AccountController extends Controller
{
    /**
     * Exportações pedidas (as mais recentes primeiro).
     */
    public function exports(Request $request): AnonymousResourceCollection
    {
        $exports = DataExport::query()->where('user_id', $this->user($request)->id)->latest()->limit(5)->get();

        return DataExportResource::collection($exports);
    }

    /**
     * Pede uma nova exportação. O ZIP é montado pela fila e um e-mail avisa quando ficar pronto.
     */
    public function requestExport(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $cooldown = (int) config('account.exports.cooldown_minutes');

        $export = DB::transaction(function () use ($user, $cooldown) {
            // Trava por usuário: dois cliques ao mesmo tempo não geram duas exportações
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            $recent = DataExport::query()
                ->where('user_id', $user->id)
                ->where(fn ($q) => $q->where('status', 'pending')->orWhere('created_at', '>', now()->subMinutes($cooldown)))
                ->exists();
            if ($recent) {
                throw ValidationException::withMessages(['export' => __('account.export_wait', ['minutes' => $cooldown])]);
            }

            $export = new DataExport;
            $export->forceFill(['user_id' => $user->id, 'status' => 'pending'])->save();

            return $export;
        });

        ExportAccountData::dispatch($export->id)->afterCommit();

        return (new DataExportResource($export->refresh()))->response()->setStatusCode(202);
    }

    /**
     * Baixa o ZIP de uma exportação pronta (só a própria pessoa).
     */
    public function download(Request $request, string $export): StreamedResponse
    {
        $row = DataExport::query()->where('user_id', $this->user($request)->id)->findOrFail($export);
        abort_unless($row->downloadable() && $row->disk !== null && $row->path !== null, 410, __('account.export_gone'));

        return Storage::disk($row->disk)->download($row->path, 'artzen-dados-'.$row->created_at->format('Y-m-d').'.zip', [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * O que a exclusão da conta apaga, e o que impede de excluir agora.
     */
    public function deletion(Request $request, AccountDeleter $deleter): JsonResponse
    {
        $user = $this->user($request);

        return response()->json(['data' => [
            'workspaces' => DB::table('workspaces')->where('owner_id', $user->id)->whereNull('deleted_at')->orderBy('name')->pluck('name'),
            'blockers' => $deleter->blockers($user),
        ]]);
    }

    /**
     * Exclui a conta de vez, com os estúdios de que a pessoa é dona. Pede a senha.
     */
    public function destroy(Request $request, AccountDeleter $deleter): Response
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $user = $this->user($request);
        if (! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => __('account.wrong_password')]);
        }

        $name = $user->name;
        $email = $user->email;
        $workspaces = $deleter->delete($user);

        // Encerra esta sessão; as de outros aparelhos deixam de valer porque o usuário não existe mais
        RejectRevokedSession::revoke($request->session()->getId());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        try {
            Mail::to($email)->send(new AccountDeletedMail($name, $workspaces));
        } catch (Throwable $e) {
            Log::warning('Falha ao confirmar exclusão da conta por e-mail', ['erro' => $e->getMessage()]);
        }

        return response()->noContent();
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
