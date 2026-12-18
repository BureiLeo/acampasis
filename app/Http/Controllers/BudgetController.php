<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetItemRequest;
use App\Http\Requests\FinancialEntryRequest;
use App\Models\BudgetItem;
use App\Models\Camp;
use App\Services\CampBudget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function simulator(Request $request, CampBudget $budget): View|RedirectResponse
    {
        [$camps, $selected] = $this->selectCamp($request);
        if (! $selected) {
            return to_route('finance.index');
        }

        $camp = Camp::findOrFail($selected->id);
        $forecast = $budget->calculate($camp)['forecast'];
        $donations = (int) $camp->entries()->whereNull('cancelled_at')
            ->where('type', 'entrada')->where('category', 'Doações')->sum('amount_cents');

        return view('simulator', compact('camp', 'camps', 'forecast', 'donations'));
    }

    public function index(Request $request, CampBudget $budget): View|RedirectResponse
    {
        [$camps,$selected] = $this->selectCamp($request);
        if (! $selected) {
            return to_route('finance.index');
        }
        $camp = Camp::findOrFail($selected->id);
        $report = $budget->calculate($camp);
        $categories = $report['rows']->pluck('category')->merge(['Alimentação', 'Transporte', 'Locação', 'Materiais', 'Camisetas', 'Saúde', 'Outros'])->unique()->sort();

        return view('budget', compact('camp', 'camps', 'report', 'categories'));
    }

    public function store(BudgetItemRequest $request, Camp $camp): RedirectResponse
    {
        return $this->save($request, $camp, $camp->budgetItems()->make());
    }

    public function update(BudgetItemRequest $request, Camp $camp, BudgetItem $budgetItem): RedirectResponse
    {
        return $this->save($request, $camp, $budgetItem);
    }

    private function save(BudgetItemRequest $request, Camp $camp, BudgetItem $item): RedirectResponse
    {
        $item->fill($request->safe()->only(['description', 'category', 'quantity']));
        $item->unit_cents = FinancialEntryRequest::cents($request->validated('unit_price'));
        $item->user_id = $request->user()->id;
        $item->save();

        return to_route('finance.budget', ['edicao' => $camp->id])->with('status', 'Orçamento atualizado.');
    }

    public function destroy(Request $request, Camp $camp, BudgetItem $budgetItem): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        $budgetItem->delete();

        return to_route('finance.budget', ['edicao' => $camp->id])->with('status', 'Item retirado do orçamento. As contas e os lançamentos foram mantidos.');
    }
}
