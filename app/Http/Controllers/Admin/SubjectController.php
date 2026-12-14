<?php

namespace App\Http\Controllers\Admin;

use App\Exports\TemplateArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\SubjectsImport;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SubjectController extends Controller
{
    /**
     * @var list<string>
     */
    private const ALLOWED_PER_PAGE = ['10', '20', '25', '50', '100', 'all'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $requestedPerPage = (string) $request->query('per_page', '20');
        $perPageOption = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : '20';

        $query = Subject::query()
            ->when($search !== '', fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
            ->orderBy('code');

        $perPageLimit = $perPageOption === 'all'
            ? max(1, min(1000, (clone $query)->count()))
            : (int) $perPageOption;

        $subjects = $query
            ->paginate($perPageLimit)
            ->withQueryString();

        $perPageOptions = self::ALLOWED_PER_PAGE;

        return view('admin.subjects.index', compact('subjects', 'search', 'perPageOption', 'perPageOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        Subject::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $subject->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $subject->delete();

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:subjects,id'],
        ]);

        $deleted = Subject::query()
            ->whereIn('id', array_map('intval', $validated['ids']))
            ->delete();

        return redirect()
            ->back()
            ->with('success', "{$deleted} mata pelajaran berhasil dihapus secara massal.");
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $import = new SubjectsImport;
        Excel::import($import, $request->file('file'));

        return redirect()
            ->route('admin.subjects.index')
            ->with(
                'success',
                "Import mata pelajaran selesai: {$import->createdCount} mapel baru ditambahkan, {$import->updatedCount} diperbarui, {$import->skippedCount} baris dilewati."
            );
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(
            new TemplateArrayExport(
                ['kode', 'nama'],
                [
                    ['PAI', 'Pendidikan Agama dan Budi Pekerti'],
                    ['PPKN', 'Pendidikan Pancasila'],
                    ['BIND', 'Bahasa Indonesia'],
                    ['MTK', 'Matematika'],
                    ['IPA', 'Ilmu Pengetahuan Alam'],
                    ['IPS', 'Ilmu Pengetahuan Sosial'],
                    ['BING', 'Bahasa Inggris'],
                    ['PJOK', 'Pendidikan Jasmani, Olahraga, dan Kesehatan'],
                    ['INF', 'Informatika'],
                    ['SBK', 'Seni Budaya dan Prakarya'],
                    ['BSUN', 'Bahasa Sunda'],
                ]
            ),
            'template-import-mata-pelajaran.xlsx'
        );
    }
}
