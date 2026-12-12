<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerCooperationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PartnerController extends Controller
{
    public function index()
    {
        $partners = Partner::with('cooperationDocuments')->orderBy('sort_order')->get();

        return view('admin.partner.index', compact('partners'));
    }

    public function documents()
    {
        $documents = PartnerCooperationDocument::with('partner')->latest()->get();

        return view('admin.partner.documents', compact('documents'));
    }

    public function show(Partner $partner)
    {
        return response()->json($partner->load('cooperationDocuments'));
    }

    public function downloadDocument(PartnerCooperationDocument $document)
    {
        $path = storage_path('app/partner-documents/' . basename($document->file_name));
        abort_unless(File::exists($path), 404);

        return response()->download($path, $document->original_name);
    }

    public function destroyDocument(PartnerCooperationDocument $document)
    {
        $this->deleteDocument($document->file_name);
        $document->delete();

        return redirect()->route('admin.partner.index')->with('success', 'Dokumen kerja sama berhasil dihapus');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'logo'       => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cooperation_documents' => 'nullable|array',
            'cooperation_documents.*' => 'file|mimes:pdf,doc,docx|max:10240',
            'website'    => 'nullable|url',
            'address'    => 'required|string',
            'sort_order' => 'nullable|integer',
            'is_active'  => 'nullable|boolean',
        ]);

        $logoName = null;

        if ($request->hasFile('logo')) {
            $logoName = time() . '.' . $request->logo->extension();

            $request->logo->move(
                public_path('partner'),
                $logoName
            );
        }

        $partner = Partner::create([
            'name'       => $request->name,
            'logo'       => $logoName,
            'website'    => $request->website,
            'address'    => $request->address,
            'sort_order' => $request->sort_order ?? 0,
            'is_active'  => $request->boolean('is_active'),
        ]);

        $this->storeDocuments($request, $partner);

        return redirect()
            ->route('admin.partner.index')
            ->with('success', 'Partner berhasil ditambahkan');
    }

    public function update(Request $request, Partner $partner)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'logo'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cooperation_documents' => 'nullable|array',
            'cooperation_documents.*' => 'file|mimes:pdf,doc,docx|max:10240',
            'website'    => 'nullable|url',
            'address'    => 'required|string',
            'sort_order' => 'nullable|integer',
            'is_active'  => 'nullable|boolean',
        ]);

        $logoName = $partner->logo;

        if ($request->hasFile('logo')) {

            $oldLogo = public_path('partner/' . $partner->logo);

            if (File::exists($oldLogo)) {
                File::delete($oldLogo);
            }

            $logoName = time() . '.' . $request->logo->extension();

            $request->logo->move(
                public_path('partner'),
                $logoName
            );
        }

        $partner->update([
            'name'       => $request->name,
            'logo'       => $logoName,
            'website'    => $request->website,
            'address'    => $request->address,
            'sort_order' => $request->sort_order ?? 0,
            'is_active'  => $request->boolean('is_active'),
        ]);

        $this->storeDocuments($request, $partner);

        return redirect()
            ->route('admin.partner.index')
            ->with('success', 'Partner berhasil diperbarui');
    }

    public function destroy(Partner $partner)
    {
        $logoPath = public_path('partner/' . $partner->logo);

        if (File::exists($logoPath)) {
            File::delete($logoPath);
        }

        foreach ($partner->cooperationDocuments as $document) {
            $this->deleteDocument($document->file_name);
        }

        $partner->delete();

        return redirect()
            ->route('admin.partner.index')
            ->with('success', 'Partner berhasil dihapus');
    }

    private function storeDocuments(Request $request, Partner $partner): void
    {
        $files = $request->file('cooperation_documents', []);
        $directory = storage_path('app/partner-documents');

        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        foreach ($files as $file) {
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $originalName = $file->getClientOriginalName();
            $file->move($directory, $filename);
            $partner->cooperationDocuments()->create([
                'file_name' => $filename,
                'original_name' => $originalName,
            ]);
        }
    }

    private function deleteDocument(?string $filename): void
    {
        if ($filename) {
            $path = storage_path('app/partner-documents/' . basename($filename));
            if (File::exists($path)) {
                File::delete($path);
            }
        }
    }
}
