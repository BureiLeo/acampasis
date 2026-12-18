<?php

namespace Tests\Feature;

use App\Models\Camp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskBoardTest extends TestCase
{
    use RefreshDatabase;

    private Camp $camp;

    private Camp $next;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'secretaria', 'active' => true]));
        $this->camp = Camp::create(['name' => 'Serra', 'location' => 'Local', 'starts_on' => '2027-03-01', 'ends_on' => '2027-03-04']);
        $this->next = Camp::create(['name' => 'Vale', 'location' => 'Local', 'starts_on' => '2027-04-01', 'ends_on' => '2027-04-04']);
    }

    public function test_secretary_uses_template_and_import_resets_progress(): void
    {
        $this->get('/tarefas?edicao='.$this->camp->id)->assertOk()->assertSee('Vale')->assertSee('Usar modelo');
        $this->get('/tarefas?novo=camisetas')->assertOk()->assertSee('Solicitar orçamentos')->assertSee('Organizar a entrega');
        $data = ['title' => 'Camisetas', 'team' => 'secretaria', 'state' => 'andamento', 'priority' => 'alta', 'phase' => 'antes', 'due_on' => '2027-02-27', 'revision' => 0, 'items' => "Arte\nEntrega"];
        $this->post(route('tasks.create', $this->camp), ['template' => 'camisetas', 'items' => "Arte\nOrganizar a entrega", 'checked' => [7]] + $data)->assertSessionHasNoErrors()->assertRedirect();
        $task = $this->camp->tasks()->firstOrFail();
        $this->assertTrue($task->checklist['Organizar a entrega']);
        $this->get('/tarefas?minhas=1')->assertOk()->assertSee('1/2');
        $this->put(route('tasks.save', [$this->camp, $task]), ['revision' => 1, 'checked' => [0], 'state' => 'feita'] + $data)->assertSessionHasNoErrors();
        $this->assertTrue($task->fresh()->done);
        $this->assertTrue($task->fresh()->checklist['Arte']);
        $this->put(route('tasks.save', [$this->camp, $task]), $data)->assertSessionHasErrors('revision');
        foreach ([1, 2] as $attempt) {
            $this->post(route('tasks.copy', $this->next), ['source' => $this->camp->id])->assertRedirect();
        }
        $copy = $this->next->tasks()->sole();
        $this->assertSame('2027-03-30', $copy->due_on->toDateString());
        $this->assertFalse($copy->done);
        $this->assertFalse($copy->checklist['Arte']);
        $this->assertSame('secretaria', $copy->team);
    }

    public function test_assignee_can_update_progress_and_share_a_private_file_only_on_own_task(): void
    {
        Storage::fake('local');
        $worker = User::factory()->create(['active' => true, 'role' => 'equipe']);
        $task = $this->camp->tasks()->create(['title' => 'Transporte', 'assignees' => [$worker->id], 'checklist' => ['Reservar' => false], 'due_on' => today()->subDay()]);
        $other = $this->camp->tasks()->create(['title' => 'Privada']);
        $this->actingAs($worker);
        $this->get('/tarefas?edicao='.$this->camp->id.'&atrasadas=1')->assertOk()->assertSee('Transporte')->assertDontSee('Privada');
        $this->get('/tarefas?tarefa='.$task->id)->assertOk()->assertSee('Reservar');
        $this->get('/tarefas?tarefa='.$other->id)->assertForbidden();
        $this->post(route('tasks.create', $this->camp))->assertForbidden();
        $this->put(route('tasks.save', [$this->next, $task]))->assertNotFound();
        $this->put(route('tasks.save', [$this->camp, $other]))->assertForbidden();
        $this->put(route('tasks.save', [$this->camp, $task]), ['state' => 'andamento', 'checked' => [0], 'revision' => 0, 'title' => 'Inválida'])->assertSessionHasNoErrors();
        $this->assertSame('Transporte', $task->fresh()->title);
        $this->assertTrue($task->fresh()->checklist['Reservar']);
        $url = route('tasks.comment', [$this->camp, $task]);
        $this->post($url, ['file' => UploadedFile::fake()->create('a.php', 1)])->assertSessionHasErrors('file');
        $this->post($url, ['comment' => 'Reserva feita', 'file' => UploadedFile::fake()->create('reserva.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $event = $this->get('/tarefas?tarefa='.$task->id)->assertSee('Reserva feita')->viewData('events')->first();
        $file = route('tasks.download', [$this->camp, $task, $event->id]);
        $this->get($file)->assertDownload();
        $this->actingAs(User::factory()->create(['role' => 'equipe', 'active' => true]));
        $this->get($file)->assertForbidden();
        $this->post($url, ['comment' => 'Teste'])->assertForbidden();
    }
}
