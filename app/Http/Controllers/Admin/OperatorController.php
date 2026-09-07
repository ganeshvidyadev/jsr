<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OperatorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOperatorRequest;
use App\Http\Requests\UpdateOperatorRequest;
use App\Http\Requests\VerifyOperatorRequest;
use App\Models\Operator;
use App\Services\ReferenceNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OperatorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Operator::class);
        $operators = Operator::query()->withCount('aircraft')->when(request('status'), fn ($query, $status) => $query->where('status', $status))->when(request('search'), fn ($query, $search) => $query->where(fn ($nested) => $nested->where('company_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))->latest()->paginate(20)->withQueryString();

        return view('admin.operators.index', compact('operators'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('create', Operator::class);

        return view('admin.operators.form', ['operator' => new Operator]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreOperatorRequest $request, ReferenceNumberService $references): RedirectResponse
    {
        $operator = Operator::query()->create([...$request->validated(), 'operator_number' => $references->next('OP'), 'status' => OperatorStatus::PendingVerification]);
        $operator->statusHistories()->create(['to_status' => OperatorStatus::PendingVerification->value, 'changed_by_user_id' => $request->user()->id]);

        return redirect()->route('admin.operators.show', $operator)->with('status', 'Operator created pending verification.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Operator $operator): View
    {
        $this->authorize('view', $operator);

        return view('admin.operators.show', ['operator' => $operator->load('aircraft.type', 'statusHistories.changedBy')]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Operator $operator): View
    {
        $this->authorize('update', $operator);

        return view('admin.operators.form', compact('operator'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateOperatorRequest $request, Operator $operator): RedirectResponse
    {
        $operator->update($request->validated());

        return redirect()->route('admin.operators.show', $operator)->with('status', 'Operator updated.');
    }

    public function verify(VerifyOperatorRequest $request, Operator $operator): RedirectResponse
    {
        DB::transaction(function () use ($request, $operator): void {
            $from = $operator->status;
            $operator->update(['status' => OperatorStatus::Verified, 'verified_by_user_id' => $request->user()->id, 'verified_at' => now()]);
            $operator->statusHistories()->create(['from_status' => $from->value, 'to_status' => OperatorStatus::Verified->value, 'changed_by_user_id' => $request->user()->id, 'notes' => $request->validated('notes')]);
        });

        return back()->with('status', 'Operator verified by authorized user.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Operator $operator): RedirectResponse
    {
        $this->authorize('delete', $operator);
        $operator->delete();

        return redirect()->route('admin.operators.index')->with('status', 'Operator archived.');
    }
}
