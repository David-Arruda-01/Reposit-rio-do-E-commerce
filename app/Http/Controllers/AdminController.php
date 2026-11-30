<?php

namespace App\Http\Controllers;

use App\Models\AdminActionLog;
use App\Models\FeaturedAnnouncementPayment;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Services\AdminLogReader;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function index(AdminLogReader $logs)
    {
        return view('admin.dashboard', [
            'usersCount' => User::query()->count(),
            'suspendedUsersCount' => User::query()->whereNotNull('suspended_at')->count(),
            'activeAnnouncementsCount' => Product::query()
                ->where('status', 'ativo')
                ->where('stock', '>', 0)
                ->whereNull('admin_suspended_at')
                ->whereHas('user', fn($query) => $query->whereNull('suspended_at'))
                ->count()
                + Service::query()
                ->where('status', 'ativo')
                ->whereNull('admin_suspended_at')
                ->whereHas('user', fn($query) => $query->whereNull('suspended_at'))
                ->count(),
            'featuredCount' => DB::query()
                ->fromSub(
                    FeaturedAnnouncementPayment::query()
                        ->active()
                        ->select('announcement_type', 'announcement_id')
                        ->distinct(),
                    'active_announcements'
                )
                ->count(),
            'recentErrors' => $logs->recentErrors(),
        ]);
    }

    public function announcements(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', Rule::in(['product', 'service'])],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'suspended'])],
        ]);
        $products = DB::table('products as p')
            ->join('users as owner', 'owner.id', '=', 'p.user_id')
            ->leftJoin('sellers as seller', 'seller.id', '=', 'p.seller_id')
            ->select([
                'p.id',
                DB::raw("'product' as announcement_type"),
                'p.name',
                'p.description',
                'p.price',
                'p.image',
                'p.images',
                'p.status as publication_status',
                'p.admin_suspended_at',
                'p.admin_suspension_reason',
                'owner.id as seller_user_id',
                'owner.email as seller_email',
                DB::raw('COALESCE(seller.name, owner.name) as seller_name'),
                'p.created_at',
            ]);
        $services = DB::table('services as s')
            ->join('users as owner', 'owner.id', '=', 's.user_id')
            ->leftJoin('sellers as seller', 'seller.id', '=', 's.seller_id')
            ->select([
                's.id',
                DB::raw("'service' as announcement_type"),
                's.name',
                's.description',
                's.price',
                's.image',
                's.images',
                's.status as publication_status',
                's.admin_suspended_at',
                's.admin_suspension_reason',
                'owner.id as seller_user_id',
                'owner.email as seller_email',
                DB::raw('COALESCE(seller.name, owner.name) as seller_name'),
                's.created_at',
            ]);

        $query = DB::query()->fromSub($products->unionAll($services), 'announcements');

        if (! empty($filters['type'])) {
            $query->where('announcement_type', $filters['type']);
        }
        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('seller_name', 'like', "%{$search}%")
                    ->orWhere('seller_email', 'like', "%{$search}%");
            });
        }
        if (($filters['status'] ?? null) === 'suspended') {
            $query->whereNotNull('admin_suspended_at');
        } elseif (($filters['status'] ?? null) === 'active') {
            $query->whereNull('admin_suspended_at')->where('publication_status', 'ativo');
        } elseif (($filters['status'] ?? null) === 'inactive') {
            $query->whereNull('admin_suspended_at')->where('publication_status', 'inativo');
        }

        return view('admin.announcements', [
            'announcements' => $query
                ->orderByDesc('created_at')
                ->orderByDesc('announcement_type')
                ->orderByDesc('id')
                ->paginate(6)
                ->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function suspendAnnouncement(Request $request, string $type, int $announcement)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $item = $this->announcement($type, $announcement);

        if ($item->admin_suspended_at) {
            return back()->with('status', 'O anúncio já está suspenso.');
        }

        DB::transaction(function () use ($item, $type, $announcement, $validated): void {
            $item->forceFill([
                'admin_suspended_at' => now(),
                'admin_suspended_by' => Auth::id(),
                'admin_suspension_reason' => $validated['reason'],
            ])->save();
            $this->audit('announcement.suspended', $type, $announcement, ['reason' => $validated['reason']]);
        });

        return back()->with('status', 'Anúncio suspenso e removido da vitrine.');
    }

    public function restoreAnnouncement(string $type, int $announcement)
    {
        $item = $this->announcement($type, $announcement);

        if (! $item->admin_suspended_at) {
            return back()->with('status', 'O anúncio já está ativo para moderação.');
        }

        DB::transaction(function () use ($item, $type, $announcement): void {
            $item->forceFill([
                'admin_suspended_at' => null,
                'admin_suspended_by' => null,
                'admin_suspension_reason' => null,
            ])->save();
            $this->audit('announcement.restored', $type, $announcement);
        });

        return back()->with('status', 'Suspensão administrativa removida.');
    }

    public function users(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
            'type' => ['nullable', Rule::in(['all', 'seller', 'admin', 'customer'])],
        ]);
        $query = User::query()
            ->with('sellerProfile')
            ->withCount('products')
            ->addSelect([
                'services_count' => DB::table('services')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('services.user_id', 'users.id'),
            ]);

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if (($filters['status'] ?? null) === 'suspended') {
            $query->whereNotNull('suspended_at');
        } elseif (($filters['status'] ?? null) === 'active') {
            $query->whereNull('suspended_at');
        }
        if (($filters['type'] ?? null) === 'seller') {
            $query->whereHas('sellerProfile');
        } elseif (($filters['type'] ?? null) === 'admin') {
            $query->where('is_admin', true);
        } elseif (($filters['type'] ?? null) === 'customer') {
            $query->whereDoesntHave('sellerProfile')->where('is_admin', false);
        }

        return view('admin.users', [
            'users' => $query->orderBy('name')->orderBy('id')->paginate(25)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function showUser(User $user)
    {
        return view('admin.user', [
            'user' => $user,
            'products' => Product::query()->where('user_id', $user->id)->latest()->get(),
            'services' => Service::query()->where('user_id', $user->id)->latest()->get(),
        ]);
    }

    public function suspendUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);
        abort_if($user->is_admin || $user->is(Auth::user()), 403);

        DB::transaction(function () use ($user, $validated): void {
            $user->forceFill([
                'suspended_at' => now(),
                'suspended_by' => Auth::id(),
                'suspension_reason' => $validated['reason'],
            ])->save();
            $this->audit('user.suspended', 'user', $user->id, ['reason' => $validated['reason']]);
        });

        return back()->with('status', 'Usuário suspenso. A conta será desconectada na próxima requisição.');
    }

    public function restoreUser(User $user)
    {
        abort_if($user->is_admin, 403);

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'suspended_at' => null,
                'suspended_by' => null,
                'suspension_reason' => null,
            ])->save();
            $this->audit('user.restored', 'user', $user->id);
        });

        return back()->with('status', 'Usuário reativado.');
    }

    public function logs(Request $request, AdminLogReader $reader)
    {
        $filters = $request->validate([
            'level' => ['nullable', Rule::in(['DEBUG', 'INFO', 'NOTICE', 'WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return view('admin.logs', [
            'logs' => $reader->paginate($filters),
            'filters' => $filters,
        ]);
    }

    private function announcement(string $type, int $id): Product|Service
    {
        abort_unless(in_array($type, ['product', 'service'], true), 404);

        $model = $type === 'product' ? Product::class : Service::class;

        return $model::query()->findOrFail($id);
    }

    private function audit(string $action, string $type, int $id, array $details = []): void
    {
        AdminActionLog::create([
            'admin_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $id,
            'details' => $details,
        ]);
    }
}
