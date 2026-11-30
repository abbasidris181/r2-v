<?php

namespace App\Http\Controllers\Admin;

use App\ChangeUserAccess;
use App\Http\Controllers\ServicePageController;
use App\Models\AdminAudit;
use App\Models\User;
use App\WalletAdjustment;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UsersController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize($request->route('userId'));
        $this->readInput($request->query(), ['search', 'statusFilter']);
        $this->readInput($request->old(), ['firstName', 'middleName', 'surname', 'email', 'phone', 'business', 'address', 'role', 'direction', 'amount', 'reason']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSaveProfile(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('userId'));
        $this->readInput($request->all(), ['firstName', 'middleName', 'surname', 'email', 'phone', 'business', 'address']);
        $this->saveProfile();

        return $this->finish($request, 'admin.users.show', ['userId' => $this->userId]);
    }

    public function handleAdjustWallet(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('userId'));
        $this->readInput($request->all(), ['direction', 'amount', 'reason', 'requestKey']);
        $this->adjustWallet(app(WalletAdjustment::class));

        return $this->finish($request, 'admin.users.show', ['userId' => $this->userId]);
    }

    public function handleToggleStatus(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('userId'));
        $this->toggleStatus();

        return $this->finish($request, 'admin.users.show', ['userId' => $this->userId]);
    }

    public function handleResetPassword(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('userId'));
        $this->readInput($request->all(), ['newPassword', 'newPassword_confirmation']);
        $this->resetPassword();

        return $this->finish($request, 'admin.users.show', ['userId' => $this->userId]);
    }

    public function handleSaveAccess(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('userId'));
        $this->readInput($request->all(), ['role']);
        $this->saveAccess(app(ChangeUserAccess::class));

        return $this->finish($request, 'admin.users.show', ['userId' => $this->userId]);
    }

    public ?int $userId = null;

    public string $requestKey = '';

    public string $role = 'users';

    public string $search = '';

    public string $statusFilter = 'all';

    public string $firstName = '';

    public string $middleName = '';

    public string $surname = '';

    public string $email = '';

    public string $phone = '';

    public string $business = '';

    public string $address = '';

    public string $direction = 'credit';

    public string $amount = '';

    public string $reason = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    private function initialize(?int $userId = null): void
    {
        $this->userId = $userId;
        $this->requestKey = (string) Str::uuid();

        if ($userId !== null) {
            $user = $this->targetUser();
            if (Gate::allows('roles.manage')) {
                $this->role = $user->role;
            }
            if (! Gate::allows('users.edit')) {
                return;
            }
            $this->firstName = $user->first_name ?? '';
            $this->middleName = $user->middle_name ?? '';
            $this->surname = $user->surname ?? '';
            $this->email = $user->email;
            $this->phone = $user->phone ?? '';
            $this->business = $user->business ?? '';
            $this->address = $user->address ?? '';
        }
    }

    protected function targetUser(): User
    {
        abort_if($this->userId === null, 404);

        return User::query()->findOrFail($this->userId);
    }

    private function saveProfile(): void
    {
        Gate::authorize('users.edit');
        $user = $this->targetUser();
        $this->authorizeCustomerTarget($user);
        $this->firstName = trim($this->firstName);
        $this->middleName = trim($this->middleName);
        $this->surname = trim($this->surname);
        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'firstName' => ['required', 'string', 'max:100'],
            'middleName' => ['nullable', 'string', 'max:100'],
            'surname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'business' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);
        if (mb_strlen(implode(' ', array_filter([$this->firstName, $this->middleName, $this->surname], static fn (string $part): bool => $part !== ''))) > 255) {
            throw ValidationException::withMessages(['middleName' => 'The full name must not exceed 255 characters.']);
        }

        DB::transaction(function () use ($user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->authorizeCustomerTarget($user);
            $user->fill([
                'first_name' => $this->firstName, 'middle_name' => $this->middleName ?: null, 'surname' => $this->surname,
                'name' => implode(' ', array_filter([$this->firstName, $this->middleName, $this->surname], static fn (string $part): bool => $part !== '')), 'email' => $this->email,
                'phone' => trim($this->phone), 'business' => trim($this->business), 'address' => trim($this->address),
            ]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $fields = array_keys($user->getDirty());
            $user->save();
            AdminAudit::create(['actor_id' => Auth::id(), 'user_id' => $user->id, 'event' => 'user.updated', 'details' => ['fields' => $fields]]);
        });

        session()->flash('status', 'User profile updated.');
    }

    private function adjustWallet(WalletAdjustment $adjustment): void
    {
        Gate::authorize('wallet.adjust');
        $user = $this->targetUser();
        $this->amount = trim($this->amount);
        $transaction = $adjustment->apply(Auth::user(), $user->id, $this->direction, $this->amount, $this->reason, $this->requestKey);
        $this->reset('amount', 'reason');
        $this->requestKey = (string) Str::uuid();
        session()->flash('status', 'Wallet adjustment recorded: '.$transaction->reference);
    }

    private function toggleStatus(): void
    {
        Gate::authorize('users.status');

        DB::transaction(function (): void {
            $user = User::query()->lockForUpdate()->findOrFail($this->userId);

            $this->authorizeCustomerTarget($user);
            if ($user->role === 'super_admin') {
                throw ValidationException::withMessages(['accountStatus' => 'Administrator accounts cannot be suspended here.']);
            }

            $user->is_active = ! $user->is_active;
            $user->remember_token = Str::random(60);
            $user->save();
            $this->revokeDatabaseSessions($user);
            AdminAudit::create(['actor_id' => Auth::id(), 'user_id' => $user->id, 'event' => $user->is_active ? 'user.activated' : 'user.suspended']);
        });

        session()->flash('status', 'Account status updated.');
    }

    private function resetPassword(): void
    {
        Gate::authorize('users.password');
        $user = $this->targetUser();
        $this->authorizeCustomerTarget($user);
        $this->validate([
            'newPassword' => ['required', 'string', 'min:8', 'max:72', 'confirmed', function (string $attribute, mixed $value, Closure $fail): void {
                if (strlen($value) > 72) {
                    $fail('The password must not exceed 72 bytes.');
                }
            }],
        ]);

        DB::transaction(function () use ($user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->authorizeCustomerTarget($user);
            $user->password = $this->newPassword;
            $user->remember_token = Str::random(60);
            $user->save();
            $this->revokeDatabaseSessions($user);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            AdminAudit::create(['actor_id' => Auth::id(), 'user_id' => $user->id, 'event' => 'user.password_reset']);
        });

        $this->reset('newPassword', 'newPassword_confirmation');
        session()->flash('status', 'Password reset. Existing sessions and remember-me access have been revoked.');

        if ($user->id === Auth::id()) {
            $this->logout();
        }
    }

    protected function revokeDatabaseSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    protected function authorizeCustomerTarget(User $user): void
    {
        abort_unless(Gate::allows('roles.manage') || $user->role === 'users', 403);
    }

    private function saveAccess(ChangeUserAccess $access): void
    {
        Gate::authorize('roles.manage');
        $access->apply(Auth::user(), $this->targetUser()->id, $this->role);
        session()->flash('status', 'Account role updated.');
    }

    protected function render(): View
    {
        $columns = ['id', 'name', 'role', 'is_active', 'created_at'];
        if (Gate::allows('users.contact')) {
            $columns = array_merge($columns, ['email', 'phone', 'first_name', 'middle_name', 'surname', 'business', 'address', 'email_verified_at', 'last_login_at']);
        }
        if (Gate::allows('users.balances')) {
            $columns[] = 'wallet_balance';
        }
        $query = User::query()->select($columns);
        if (Gate::allows('users.transactions')) {
            $query->withCount('walletTransactions');
        }
        if (trim($this->search) !== '') {
            $search = '%'.trim($this->search).'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', $search);
                if (Gate::allows('users.contact')) {
                    $query->orWhere('email', 'like', $search)->orWhere('phone', 'like', $search);
                }
            });
        }
        if (in_array($this->statusFilter, ['active', 'suspended'], true)) {
            $query->where('is_active', $this->statusFilter === 'active');
        }
        $user = $this->userId === null ? null : User::query()->select($columns)->findOrFail($this->userId);

        return view('portal.admin.users', [
            'users' => $user === null ? $query->latest('id')->paginate(15) : null,
            'selectedUser' => $user,
            'latestTransactions' => $user !== null && Gate::allows('users.transactions') ? $user->walletTransactions()->with('actor:id,name')->latest('id')->limit(20)->get() : collect(),
            'userAudits' => $user !== null && Gate::allows('users.activity') ? AdminAudit::query()->where('user_id', $user->id)->with('actor:id,name')->latest('id')->limit(10)->get() : collect(),
        ]);
    }
}
