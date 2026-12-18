<?php

namespace App\Http\Controllers;

use App\Models\Camp;
use App\Models\FinancialEntry;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReceiptController extends Controller
{
    public function store(Request $request, Camp $camp, FinancialEntry $entry): RedirectResponse
    {
        $bag = 'receipts'.$entry->id;
        $request->validateWithBag($bag, [
            'file' => ['bail', 'required', 'file', 'max:2048', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png'],
        ], [
            'file.required' => 'Selecione um arquivo.',
            'file.uploaded' => 'Falha no envio. Verifique se o arquivo tem até 2 MB.',
            'file.max' => 'Cada comprovante pode ter até 2 MB.',
            'file.mimes' => 'Envie PDF, JPG ou PNG.',
            'file.extensions' => 'Use a extensão PDF, JPG, JPEG ou PNG.',
        ]);

        $file = $request->file('file');
        $extension = $file->extension();
        $original = strtolower($file->getClientOriginalExtension());
        if (($original === 'jpeg' ? 'jpg' : $original) !== ($extension === 'jpeg' ? 'jpg' : $extension)) {
            return back()->withErrors(['file' => 'A extensão não corresponde ao conteúdo do arquivo.'], $bag);
        }
        $name = Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 150, '');
        $receipt = new Receipt;
        $receipt->user_id = $request->user()->id;
        $receipt->filename = ($name ?: 'comprovante').'.'.$extension;
        $receipt->bytes = $file->getSize();
        $path = null;
        try {
            $path = $file->store("{$camp->id}/{$entry->id}", 'receipts');
            $receipt->path = $path;
            $entry->receipts()->save($receipt);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('receipts')->delete($path);
            }
            report($exception);

            return back()->withErrors(['file' => 'Não foi possível guardar o comprovante. Tente novamente.'], $bag);
        }

        return to_route('finance.index', ['edicao' => $camp->id, 'lancamento' => $entry->id])
            ->with('status', 'Comprovante anexado ao lançamento #'.$entry->id.'.');
    }

    public function download(Camp $camp, FinancialEntry $entry, Receipt $receipt): StreamedResponse
    {
        $disk = Storage::disk('receipts');
        abort_unless($disk->exists($receipt->path), 404);
        $name = 'comprovante-'.$entry->id.'-'.$receipt->id.'.'.pathinfo($receipt->path, PATHINFO_EXTENSION);

        return $disk->download($receipt->path, $name, ['X-Content-Type-Options' => 'nosniff', 'Content-Type' => 'application/octet-stream']);
    }
}
