<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Services\QrCode;
use Illuminate\Http\Request;

class TableController extends Controller
{
    public function index()
    {
        return view('dashboard.tables', ['tables' => $this->restaurant()->tables]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'count' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $r = $this->restaurant();
        $adding = ! empty($data['label']) ? 1 : ($data['count'] ?? 1);
        $current = $r->tables()->count();
        if (! $r->hasRoomFor('max_tables', $current, $adding)) {
            $max = $r->limit('max_tables');
            $left = max(0, $max - $current);

            return back()->withInput()->with('error', "Votre formule {$r->planName()} est limitée à {$max} tables"
                .($left ? " (encore {$left} possible".($left > 1 ? 's' : '').')' : '').'. Passez à la formule Pro pour en ajouter davantage.');
        }

        if (! empty($data['label'])) {
            $r->tables()->create(['label' => $data['label']]);
        } else {
            // création en série : Table 1, Table 2, …
            $start = $r->tables()->count() + 1;
            for ($i = 0; $i < ($data['count'] ?? 1); $i++) {
                $r->tables()->create(['label' => 'Table '.($start + $i)]);
            }
        }

        return back()->with('status', 'Tables ajoutées.');
    }

    public function update(Request $request, DiningTable $table)
    {
        $this->own($table);
        $table->update($request->validate(['label' => ['required', 'string', 'max:40']]));

        return back()->with('status', 'Table renommée.');
    }

    public function destroy(DiningTable $table)
    {
        $this->own($table);
        $table->delete();

        return back()->with('status', 'Table supprimée. Son QR code ne fonctionne plus pour cette table.');
    }

    /** QR code SVG à télécharger (une table, ou le menu général sans table). */
    public function qr(?DiningTable $table = null)
    {
        $r = $this->restaurant();
        if ($table?->exists) {
            $this->own($table);
        }
        $name = $r->slug.($table?->exists ? '-'.str($table->label)->slug() : '').'-qr.svg';

        return response(QrCode::svg($r->publicUrl($table?->exists ? $table : null), 600), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    /** Planche de chevalets à imprimer. */
    public function print()
    {
        $r = $this->restaurant();
        $tables = $r->tables;

        return view('dashboard.print', [
            'cards' => $tables->isEmpty()
                ? collect([['label' => null, 'svg' => QrCode::svg($r->publicUrl())]])
                : $tables->map(fn ($t) => ['label' => $t->label, 'svg' => QrCode::svg($r->publicUrl($t))]),
        ]);
    }
}
