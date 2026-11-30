<?php

namespace App\Http\Controllers;

use App\Models\ConsumableTransaction;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyConsumablesController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $employeeId = Employee::query()->where('user_id', $user->id)->value('id');
        $received = ConsumableTransaction::query()->with(['item', 'recordedBy'])
            ->where('type', 'out')->where('recipient_employee_id', $employeeId ?? 0)
            ->latest('occurred_at')->latest('id')->paginate(20, ['*'], 'received_page');
        $locations = ConsumableTransaction::query()->with(['item', 'recipientLocation', 'recordedBy'])
            ->where('type', 'out')->where('recipient_manager_user_id', $user->id)
            ->latest('occurred_at')->latest('id')->paginate(20, ['*'], 'location_page');

        return view('operations.consumables.my-received', compact('received', 'locations'));
    }
}
