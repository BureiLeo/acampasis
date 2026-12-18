<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\FinancialEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceReportTest extends TestCase
{
    use RefreshDatabase;

    private Camp $camp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('receipts');
        $this->actingAs(User::factory()->create(['role' => 'tesouraria', 'active' => true]));
        $this->camp = Camp::create(['name' => 'Serra', 'location' => 'Sítio', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-05']);
        $this->camp->income_cents = 5000;
        $this->camp->expense_cents = 1000;
        $this->camp->save();
    }

    private function entry(string $name = 'Compra', string $type = 'saida', int $amount = 1000, string $date = '2026-02-02'): FinancialEntry
    {
        $entry = $this->camp->entries()->make(['paid_on' => $date, 'type' => $type, 'account' => 'banco', 'category' => 'Material', 'description' => $name, 'method' => 'Pix']);
        $entry->amount_cents = $amount;
        $entry->user_id = auth()->id();
        $entry->save();

        return $entry;
    }

    public function test_multiple_private_files_are_scoped_to_entry_and_camp(): void
    {
        $entry = $this->entry();
        $other = $this->entry('Outra compra');
        $url = route('finance.receipts.store', [$this->camp, $entry]);
        $this->post($url, ['file' => UploadedFile::fake()->create('nota.pdf', 40, 'application/pdf')])->assertSessionHasNoErrors();
        $this->post($url, ['file' => UploadedFile::fake()->create('foto.png', 15, 'image/png')])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('receipts', 2);
        $receipt = $entry->receipts()->firstOrFail();
        Storage::disk('receipts')->assertExists($receipt->path);
        $download = route('finance.receipts.download', [$this->camp, $entry, $receipt]);
        $this->get($download)->assertOk()->assertDownload();
        $this->get(route('finance.receipts.download', [$this->camp, $other, $receipt]))->assertNotFound();
        $otherCamp = $this->camp->replicate();
        $otherCamp->save();
        $this->get(route('finance.receipts.download', [$otherCamp, $entry, $receipt]))->assertNotFound();
        $this->get('/financeiro?comprovante=com')->assertSee('nota.pdf')->assertDontSee('Outra compra');
        $this->get('/financeiro?comprovante=sem')->assertSee('Outra compra')->assertDontSee('nota.pdf');
        $this->get('/financeiro/prestacao')->assertOk()->assertSee('Arquivo #'.$receipt->id)->assertViewHas('missing', 1);
        foreach (['equipe', 'coordenacao', 'secretaria'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]));
            $this->get($download)->assertForbidden();
            $this->post($url)->assertForbidden();
            $this->get('/financeiro/prestacao')->assertForbidden();
            $this->get('/financeiro/prestacao.csv?edicao='.$this->camp->id)->assertForbidden();
        }
    }

    public function test_rejects_invalid_files(): void
    {
        $entry = $this->entry();
        foreach ([UploadedFile::fake()->create('arquivo.pdf', 2049, 'application/pdf'),
            UploadedFile::fake()->create('arquivo.php', 10, 'image/png'),
            UploadedFile::fake()->create('nota.pdf', 10, 'text/plain'),
            UploadedFile::fake()->create('teste.png', 20, 'application/pdf')] as $file) {
            $this->post(route('finance.receipts.store', [$this->camp, $entry]), ['file' => $file])->assertSessionHasErrorsIn('receipts'.$entry->id, 'file');
        }
        $this->assertDatabaseCount('receipts', 0);
        $this->assertEmpty(Storage::disk('receipts')->allFiles());
    }

    public function test_charts_compare_monthly_totals_and_rank_categories(): void
    {
        $this->get('/financeiro/prestacao')->assertSee('Os gráficos mensais');
        $this->entry('Receita', 'entrada', 6000, '2025-12-30');
        $this->entry('Compra', 'saida', 1000, '2026-01-01');
        $this->entry('Mercado', 'saida', 2000, '2026-01-02')->update(['category' => 'Alimentos']);
        $this->entry('Outra compra', 'saida', 1000, '2026-01-02')->update(['category' => 'Alimentos']);
        $this->get('/financeiro/prestacao')->assertOk()
            ->assertViewHas('months', ['12/2025' => ['entrada' => 6000, 'saida' => 0], '01/2026' => ['entrada' => 0, 'saida' => 4000]])
            ->assertViewHas('monthlyPeak', 6000)
            ->assertSeeInOrder(['Destino dos gastos', 'Alimentos', '75,0%', 'Material', '25,0%']);
    }

    public function test_statement_period_categories_cancellation_and_csv(): void
    {
        $this->entry('Anterior', 'entrada', 3000, '2026-01-31');
        $this->entry('Entrada local', 'entrada', 5099, '2026-02-01');
        $this->entry('=SOMA(A2)', 'saida', 1005, '2026-02-28');
        $this->entry('Interna', 'transfer', 1500);
        $cancel = $this->entry('Cancelada');
        $this->patch(route('finance.cancel', [$this->camp, $cancel]), ['reason' => 'Duplicada']);
        $this->entry('Posterior', 'saida', 4000, '2026-03-01');
        $params = ['edicao' => $this->camp->id, 'inicio' => '2026-02-01', 'fim' => '2026-02-28'];
        $this->get(route('finance.report', $params))->assertOk()->assertViewHas('opening', 7000)
            ->assertViewHas('income', 5099)->assertViewHas('expense', 1005)->assertViewHas('balance', 11094)
            ->assertViewHas('months', ['02/2026' => ['entrada' => 5099, 'saida' => 1005]])
            ->assertViewHas('transfers', 1)->assertViewHas('cancelled', 1)->assertViewHas('missing', 3)
            ->assertSee('Duplicada')->assertDontSee('Posterior');
        $this->get('/financeiro/prestacao')->assertViewHas('balance', $this->camp->financialSummary()['balance']);
        $response = $this->get(route('finance.report.csv', $params))->assertOk()->assertDownload();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('70,00;50,99;10,05;110,94', $csv);
        $this->assertStringContainsString("'=SOMA(A2)", $csv);
        $this->assertStringNotContainsString('Posterior', $csv);
        $this->get('/financeiro/prestacao?inicio=2026-03-03&fim=2026-02-01')->assertSessionHasErrors('fim');
    }
}
