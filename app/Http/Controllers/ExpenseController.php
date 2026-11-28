<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Expense::with('user');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search) {
                $q->where('nama_pengeluaran', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->string('kategori')->value());
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_pengeluaran', '>=', $request->string('dari')->value());
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_pengeluaran', '<=', $request->string('sampai')->value());
        }

        $totalFilteredNominal = (int) (clone $query)->sum('nominal');
        $totalFilteredCount = (clone $query)->count();

        $expenses = $query->orderByDesc('tanggal_pengeluaran')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('expenses.index', compact('expenses', 'totalFilteredNominal', 'totalFilteredCount'));
    }

    public function create(): View
    {
        return view('expenses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pengeluaran' => ['required', 'string', 'max:160'],
            'kategori' => ['required', Rule::in(['Bahan Baku', 'Operasional', 'Perlengkapan', 'Lainnya'])],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal_pengeluaran' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        Expense::create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('expenses.index')
            ->with('success', "Pengeluaran \"{$validated['nama_pengeluaran']}\" berhasil dicatat.");
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.edit', compact('expense'));
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pengeluaran' => ['required', 'string', 'max:160'],
            'kategori' => ['required', Rule::in(['Bahan Baku', 'Operasional', 'Perlengkapan', 'Lainnya'])],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal_pengeluaran' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense->update($validated);

        return redirect()->route('expenses.index')
            ->with('success', "Pengeluaran \"{$validated['nama_pengeluaran']}\" berhasil diperbarui.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $name = $expense->nama_pengeluaran;
        $expense->delete();

        return redirect()->route('expenses.index')
            ->with('success', "Pengeluaran \"{$name}\" berhasil dihapus.");
    }
}
